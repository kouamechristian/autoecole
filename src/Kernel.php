<?php

namespace App;

use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\HttpKernel\Kernel as BaseKernel;

class Kernel extends BaseKernel
{
    use MicroKernelTrait;

    /** Fuseau horaire de l'application (Côte d'Ivoire, UTC+0 sans heure d'été). */
    public const FUSEAU = 'Africa/Abidjan';

    public function __construct(string $environment, bool $debug)
    {
        date_default_timezone_set(self::FUSEAU);

        parent::__construct($environment, $debug);
    }
}
