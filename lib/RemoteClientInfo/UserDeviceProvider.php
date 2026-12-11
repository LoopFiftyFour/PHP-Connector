<?php

declare(strict_types=1);

namespace Loop54\API\RemoteClientInfo;

use Loop54\API\UserDevice;

/**
 * Optional addition to {@see Client} for implementations that know which
 * device the end user is shopping with.
 *
 * It is a separate interface so that existing {@see Client} implementations
 * keep working unchanged.
 */
interface UserDeviceProvider
{
    /**
     * @return UserDevice|null
     *    The end user's device, or null if it isn't known. When null, no
     *    User-Device header is sent and the engine infers the device from
     *    the User-Agent, if one is available.
     */
    public function userDevice(): ?UserDevice;
}
