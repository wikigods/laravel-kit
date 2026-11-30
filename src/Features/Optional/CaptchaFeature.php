<?php

namespace Wikigods\LaravelKit\Features\Optional;

use Wikigods\LaravelKit\Feature;

class CaptchaFeature extends Feature
{
    public function configure(): void
    {
        $this->name('captcha')
            ->description('Google reCAPTCHA con anhskohbo/no-captcha')
            ->requires('anhskohbo/no-captcha', '^3.8')
            ->publishesProvider('Anhskohbo\NoCaptcha\NoCaptchaServiceProvider')
            ->appendsToEnv([
                'NOCAPTCHA_SECRET' => '',
                'NOCAPTCHA_SITEKEY' => '',
            ]);
    }
}
