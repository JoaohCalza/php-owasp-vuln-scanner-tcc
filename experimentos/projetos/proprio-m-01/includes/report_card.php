<?php

use Escola\Repository\AttendanceRepository;
use Escola\Repository\ClassroomRepository;
use Escola\Repository\GradeRepository;
use Escola\Repository\StudentRepository;
use Escola\Repository\SubjectRepository;
use Escola\Service\GradeService;
use Escola\Service\ReportCardService;
use Escola\Support\Cipher;

$year = query_int('ano', current_year($config));
$alunoId = query_int('aluno');

$gradeRepository = new GradeRepository($database);
$cards = new ReportCardService(
    new StudentRepository($database),
    new ClassroomRepository($database),
    $gradeRepository,
    new AttendanceRepository($database),
    new GradeService($gradeRepository, new SubjectRepository($database), (float) $config['media_aprovacao'], (float) $config['media_recuperacao']),
    new Cipher((string) getenv('CIPHER_KEY')),
    (float) $config['frequencia_minima']
);

$boletim = $cards->build($alunoId, $year);
