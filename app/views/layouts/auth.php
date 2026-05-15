<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle ?? 'Auth') ?> — <?= APP_NAME ?></title>
  <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
</head>
<body>
<div class="auth-wrap">
  <div class="auth-card" style="max-width:<?= $authWidth ?? '420px' ?>">
    <div class="auth-logo" style="text-align: center;">
      <img src="<?= url('assets/img/StudyBuddy.png') ?>" alt="StudyBuddy Logo" style="height:60px;">
      <span>Study<em>Buddy</em></span>
    </div>