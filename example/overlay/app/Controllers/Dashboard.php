<?php

namespace App\Controllers;

class Dashboard extends BaseController
{
    public function index(): string
    {
        // The app's own session key, which the package fills after a Keycloak login.
        $user = db_connect()->table('users')->where('id', session('user_id'))->get()->getRowArray();

        return '<h1>CodeIgniter 4 example</h1>'
            .'<p>Signed in as <strong>'.esc($user['name']).'</strong> ('.esc($user['email']).')</p>'
            .'<p>Local user #'.esc((string) $user['id']).', keycloak_id '.esc((string) $user['keycloak_id']).'</p>'
            .'<form method="post" action="'.site_url('auth/keycloak/logout').'">'.csrf_field().'<button>Log out</button></form>';
    }
}
