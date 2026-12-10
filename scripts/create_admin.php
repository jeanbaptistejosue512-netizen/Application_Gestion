<?php
require_once __DIR__.'/../app/bootstrap.php';
if(PHP_SAPI!=='cli'){http_response_code(403);exit("CLI seulement.\n");}
$name=readline('Nom administrateur : ');$email=readline('E-mail : ');$password=readline('Mot de passe (12 caractères min.) : ');
if(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($password)<12){fwrite(STDERR,"E-mail invalide ou mot de passe trop court.\n");exit(1);}
$q=db()->prepare("INSERT INTO users(name,email,password_hash,role) VALUES(?,?,?,'admin')");
$q->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT)]);echo "Administrateur créé.\n";
