<?php

namespace Tests;

trait TracksAdminBrowserSession
{
    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
    {
        $name = config('session.cookie');
        if (isset($this->unencryptedCookies[$name])) {
            $cookies[$name] = $this->unencryptedCookies[$name];
        }

        $response = parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);
        $cookie = $response->getCookie($name, false);
        if ($cookie !== null) {
            $this->withUnencryptedCookie($name, $cookie->getValue());
        }

        return $response;
    }

    public function forgetAdminBrowserSession(): void
    {
        unset($this->unencryptedCookies[config('session.cookie')]);
    }
}
