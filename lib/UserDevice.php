<?php

declare(strict_types=1);

namespace Loop54\API;

/**
 * The device the end user is shopping with, sent to the engine as the
 * User-Device header for KPI tracking.
 *
 * The case values are the header values the engine expects.
 */
enum UserDevice: string
{
    /** Shopper uses a desktop device. */
    case Desktop = 'desktop';

    /** Shopper uses a mobile device. */
    case Mobile = 'mobile';

    /**
     * The device can't be detected with confidence. Use this only when you
     * have device detection in place; otherwise leave the device unset.
     */
    case Unknown = 'unknown';
}
