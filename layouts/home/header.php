<!doctype html>
<html lang="en">

<head>
    <title><?= $title ?></title>
    <!-- Required meta tags -->
    <meta charset="utf-8" />
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <?= metadata() ?>

    <!-- Bootstrap CSS v5.2.1 -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css"
        rel="stylesheet"
        integrity="sha384-T3c6CoIi6uLrA9TneNEoa7RxnatzjcDSCmG1MXxSR1GAsXEV/Dwwykc2MPK8M2HN"
        crossorigin="anonymous" />

    <?= $headtags ?>
</head>

<body class="">
    <header>
        <nav class="navbar navbar-expand navbar-light bg-light">
            <div class="nav navbar-nav px-5">
                <a class="nav-link <?= actived() ?>" href="/" aria-current="page">Home</a>
                <a class="nav-link <?= actived() ?>" href="<?= url('/login.php') ?>">Login</a>
                <a class="nav-link <?= actived() ?>" href="<?= url('/admin') ?>">admin</a>
            </div>
        </nav>

    </header>
    <main>