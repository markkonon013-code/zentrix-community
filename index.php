<?php
declare(strict_types=1);
require_once __DIR__ . '/app/bootstrap.php';
$user = current_user();
?><!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#080b13">
  <meta name="description" content="ZENTRIX — технологическая экосистема управления сообществами VK и Telegram.">
  <title>ZENTRIX — управление сообществами нового уровня</title>
  <link rel="icon" href="/favicon.svg" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/assets/site.css">
</head>
<body>
<div class="ambient ambient-a"></div><div class="ambient ambient-b"></div>
<header class="header"><a class="brand" href="/"><span class="brand-mark">Z</span><span>ZENTRIX<small>COMMUNITY SYSTEM</small></span></a>
<nav><a href="#platform">Платформа</a><a href="#modules">Возможности</a><a href="#security">Безопасность</a></nav>
<div class="header-actions"><?php if ($user): ?><a class="button button-ghost" href="/dashboard.php">Личный кабинет</a><?php else: ?><a class="button button-ghost" href="/login.php">Войти</a><a class="button button-primary" href="/register.php">Создать аккаунт</a><?php endif; ?></div>
</header>
<main>
<section class="hero wrap"><div class="hero-copy"><div class="eyebrow"><span class="pulse"></span> COMMUNITY MANAGEMENT PLATFORM</div>
<h1>Порядок в сообществе.<br><span>Контроль в одной системе.</span></h1>
<p class="lead">ZENTRIX объединяет инструменты управления, модерации и аналитики сообществ VK и Telegram в единой технологической экосистеме.</p>
<div class="hero-actions"><a class="button button-primary button-large" href="<?= $user ? '/dashboard.php' : '/register.php' ?>">Открыть платформу <span>↗</span></a><a class="text-link" href="#platform">Изучить возможности <span>↓</span></a></div>
<div class="hero-meta"><span><i></i> Единая система управления</span><span>VK · TELEGRAM</span></div></div>
<div class="hero-visual"><div class="orbit orbit-one"></div><div class="orbit orbit-two"></div><div class="core"><div class="core-symbol">Z</div><div class="core-name">ZENTRIX</div><div class="core-caption">CONTROL CENTER</div></div><div class="float-card card-top"><span class="dot blue"></span><div><b>Модерация активна</b><small>Система защиты работает</small></div><strong>LIVE</strong></div><div class="float-card card-bottom"><span class="mini-icon">⌘</span><div><b>Единое управление</b><small>Сообщества и сотрудники</small></div><span class="arrow">↗</span></div><div class="visual-grid"></div></div>
</section>
<section class="ticker"><div>SMART MODERATION <b>✦</b> ACCESS CONTROL <b>✦</b> COMMUNITY ANALYTICS <b>✦</b> VK & TELEGRAM <b>✦</b> SMART MODERATION <b>✦</b></div></section>
<section class="section wrap" id="platform"><div class="section-head"><div class="eyebrow">01 / ПЛАТФОРМА</div><h2>Инфраструктура для<br><span>сильных сообществ.</span></h2><p>Не набор разрозненных команд, а целостная система процессов, ролей и инструментов.</p></div>
<div class="feature-grid"><article class="feature feature-wide"><div class="feature-icon">◈</div><div class="feature-number">01</div><h3>Центр управления</h3><p>Ключевые инструменты сообщества и состояние подключённых сервисов в едином интерфейсе.</p><span class="feature-tag">CONTROL CENTER</span></article>
<article class="feature"><div class="feature-icon">⌘</div><div class="feature-number">02</div><h3>Командная работа</h3><p>Роли, отделы, полномочия и прозрачная ответственность сотрудников.</p><span class="feature-tag">TEAM & ROLES</span></article>
<article class="feature"><div class="feature-icon">⌁</div><div class="feature-number">03</div><h3>Аналитика</h3><p>Показатели активности и история действий для контроля процессов.</p><span class="feature-tag">INSIGHTS</span></article></div></section>
<section class="section security-section" id="modules"><div class="wrap security-layout"><div><div class="eyebrow">02 / ВОЗМОЖНОСТИ</div><h2>Каждый процесс.<br><span>Под контролем.</span></h2><p class="section-description">Модульная архитектура ZENTRIX позволяет развивать инструменты сообщества без потери управляемости.</p><a class="button button-primary" href="<?= $user ? '/dashboard.php' : '/register.php' ?>">Начать работу <span>↗</span></a></div>
<div class="module-list"><div class="module"><span>01</span><div><b>Модерация и защита</b><small>Правила, ограничения и контроль нарушений</small></div><em>↗</em></div><div class="module"><span>02</span><div><b>Роли и подразделения</b><small>Структура команды и матрица полномочий</small></div><em>↗</em></div><div class="module"><span>03</span><div><b>Поддержка и обращения</b><small>Обработка запросов и история коммуникаций</small></div><em>↗</em></div><div class="module"><span>04</span><div><b>Системные уведомления</b><small>Важные события и изменения конфигурации</small></div><em>↗</em></div></div></div></section>
<section class="section wrap" id="security"><div class="security-banner"><div class="security-symbol">✳</div><div><div class="eyebrow">03 / БЕЗОПАСНОСТЬ</div><h2>Доступ — только по полномочиям.</h2><p>Разделение ролей, защищённые сессии и журналирование административных действий закладываются в основу платформы.</p></div><div class="security-mark">Z<span>SECURE BY DESIGN</span></div></div></section>
<section class="cta wrap"><div class="eyebrow">ZENTRIX COMMUNITY</div><h2>Управляйте сообществом<br><span>системно.</span></h2><p>Создайте аккаунт, чтобы перейти к платформе ZENTRIX.</p><a class="button button-primary button-large" href="<?= $user ? '/dashboard.php' : '/register.php' ?>">Перейти в ZENTRIX <span>↗</span></a></section>
</main>
<footer class="footer wrap"><a class="brand" href="/"><span class="brand-mark">Z</span><span>ZENTRIX<small>COMMUNITY SYSTEM</small></span></a><span>© <?= date('Y') ?> ZENTRIX. Все права защищены.</span><span>VK · TELEGRAM</span></footer>
</body></html>