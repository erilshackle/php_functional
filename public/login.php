<?php include '@layout.php';


if (REQUEST_METHOD_POST) {

    $email = posted('email: e-mail', "required|email", $err);
    $name = posted('name: nome', "required|name", $err);
    $password = posted('password: senha', "required", $err);

    $valid = validation($_POST, [
        'email' => 'required|email',
        'name' => 'required|fullname',
        'password' => 'required'
    ], $errors);

    if (!$valid) {
        remember_form_data();
        invalidate($errors);
        post_redirect_get();
    }



    $user = db_select(
        'users',
        "email = ? AND password = ? LIMIT 1",
        [$email, password_hash($password, PASSWORD_DEFAULT)]
    );

    if (!$user) {
        flash_error('email ou password incorreto');
        remember_form_data();
        post_redirect_get();
    }
    authenticate($user);
    authenticateToken($user);
    redirect('/profile');
}

?>


<main class="container mt-5">

    <div class="w-75 mx-auto bg-light p-5">
        <h1 class="h3 mb-4">Login Form</h1>

        <?php if ($error = flash_message()): ?>
            <div class="alert <?= $error['alertType'] ?> alert-dismissible fade show"
                role="alert">
                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"
                    aria-label="Close"></button>
                <strong>Atenção</strong> <?= $error['message'] ?>
            </div>

            <script>
                var alertList = document.querySelectorAll(".alert");
                alertList.forEach(function(alert) {
                    new bootstrap.Alert(alert);
                });
            </script>

        <?php endif; ?>

        <form action="" method="post">
            <div class="mb-3">
                <label for="" class="form-label">Email</label>
                <input
                    type="email"
                    class="form-control"
                    name="email"
                    id=""
                    value="<?= old('email') ?>"
                    aria-describedby="emailHelpId"
                    placeholder="abc@mail.com" />
                <small id="emailHelpId" class="form-text text-danger"><?= invalidated('email') ?></small>
            </div>

            <div class="mb-3">
                <label for="" class="form-label">Name</label>
                <input
                    type="text"
                    class="form-control"
                    name="name"
                    id=""
                    value="<?= old('name') ?>"
                    aria-describedby="helpId"
                    placeholder="" />
                <small id="helpId" class="form-text text-danger"><?= invalidated('name') ?></small>
            </div>
            <div class="mb-3">
                <label for="" class="form-label">Password</label>
                <input
                    type="password"
                    class="form-control"
                    name="password"
                    id=""
                    placeholder="" />
                <small id="helpId" class="form-text text-danger"><?= invalidated('password') ?></small>
            </div>

            <button
                type="submit"
                class="btn btn-primary">
                Submit
            </button>

        </form>
    </div>

</main>