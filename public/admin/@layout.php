<?php include __DIR__ . '/../../core.php';

layout('admin', 'Admin', 'admin/');

auth_required(function(){
    redirect('login.php');
});
