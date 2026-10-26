/*
 * Comportamento da interface: troca de tema, área de upload (arrastar e soltar), overlay durante a análise,
 * filtros do relatório e linhas clicáveis no histórico. Sem dependências além do Bootstrap.
 */
(() => {
    'use strict';

    // Tema claro/escuro (a escolha fica salva no navegador)
    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const theme = document.documentElement.dataset.bsTheme === 'dark' ? 'light' : 'dark';
            document.documentElement.dataset.bsTheme = theme;
            try {
                localStorage.setItem('tema', theme);
            } catch (e) {}
        });
    });

    // Upload
    const form = document.querySelector('[data-upload-form]');

    if (form) {
        const dropzone = form.querySelector('[data-dropzone]');
        const input = form.querySelector('[data-file-input]');
        const fileName = form.querySelector('[data-file-name]');
        const fileHint = form.querySelector('[data-file-hint]');
        const submit = form.querySelector('[data-submit]');
        const overlay = document.querySelector('[data-scan-overlay]');
        const defaultName = fileName.textContent;
        const defaultHint = fileHint.textContent;

        const showFile = () => {
            const file = input.files[0];
            dropzone.classList.toggle('has-file', Boolean(file));
            submit.disabled = !file;
            fileName.textContent = file ? file.name : defaultName;
            fileHint.textContent = file
                ? `${(file.size / 1024 / 1024).toFixed(2).replace('.', ',')} MB · clique para trocar`
                : defaultHint;
        };

        input.addEventListener('change', showFile);

        ['dragenter', 'dragover'].forEach((type) => dropzone.addEventListener(type, (event) => {
            event.preventDefault();
            dropzone.classList.add('is-dragover');
        }));

        ['dragleave', 'drop'].forEach((type) => dropzone.addEventListener(type, (event) => {
            event.preventDefault();
            dropzone.classList.remove('is-dragover');
        }));

        dropzone.addEventListener('drop', (event) => {
            if (event.dataTransfer.files.length > 0) {
                input.files = event.dataTransfer.files;
                showFile();
            }
        });

        // A análise é síncrona: o "Analisando…" fica na frente da tela enquanto o navegador espera o servidor,
        // que no fim responde com o redirect 303 para o relatório
        form.addEventListener('submit', () => {
            overlay.hidden = false;
            submit.disabled = true;
        });

        // Ao voltar pelo histórico do navegador, a página pode vir do cache com o overlay aberto
        window.addEventListener('pageshow', () => {
            overlay.hidden = true;
            showFile();
        });
    }

    // Filtros do relatório
    const findings = document.querySelectorAll('.finding');

    if (findings.length > 0) {
        const severityButtons = document.querySelectorAll('[data-filter-severity]');
        const category = document.querySelector('[data-filter-category]');
        const file = document.querySelector('[data-filter-file]');
        const visibleCount = document.querySelector('[data-visible-count]');
        const emptyMessage = document.querySelector('[data-filter-empty]');

        const applyFilters = () => {
            const severities = [...severityButtons]
                .filter((b) => b.classList.contains('active'))
                .map((b) => b.dataset.filterSeverity);
            const term = file.value.trim().toLowerCase();
            let visible = 0;

            findings.forEach((finding) => {
                const show = severities.includes(finding.dataset.severity)
                    && (category.value === '' || finding.dataset.category === category.value)
                    && (term === '' || finding.dataset.file.includes(term));
                finding.hidden = !show;
                visible += show ? 1 : 0;
            });

            visibleCount.textContent = visible;
            emptyMessage.hidden = visible > 0;
        };

        severityButtons.forEach((button) => button.addEventListener('click', () => {
            button.classList.toggle('active');
            applyFilters();
        }));
        category.addEventListener('change', applyFilters);
        file.addEventListener('input', applyFilters);
    }

    // Histórico: a linha inteira abre o relatório
    document.querySelectorAll('[data-href]').forEach((row) => {
        row.addEventListener('click', (event) => {
            if (!event.target.closest('a')) {
                window.location.href = row.dataset.href;
            }
        });
    });
})();
