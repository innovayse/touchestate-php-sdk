<?php

declare(strict_types=1);

namespace TouchEstate\Sdk\Facades;

use Illuminate\Support\Facades\Facade;
use TouchEstate\Sdk\Service\ContactsService;
use TouchEstate\Sdk\Service\PropertiesService;

/**
 * TouchEstate Facade
 *
 * @method static PropertiesService properties()
 * @method static ContactsService contacts()
 *
 * @see \TouchEstate\Sdk\TouchEstateClient
 */
class TouchEstate extends Facade
{
    /**
     * Get the registered name of the component
     */
    protected static function getFacadeAccessor(): string
    {
        return 'touchestate';
    }
}
