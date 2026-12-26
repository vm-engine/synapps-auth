<?php

declare(strict_types=1);

/*
 * Some console tests rewrite the real synapps/config files and restore them afterwards. Under
 * `pest --parallel` two of them at once corrupt or delete each other's files, so they take turns.
 * Lock before reading the originals, unlock after restoring them.
 */
if (! function_exists('lockSynappsConfig')) {
    /** @return resource */
    function lockSynappsConfig()
    {
        $handle = fopen(sys_get_temp_dir().'/synauth-config-'.md5(synapps_path()).'.lock', 'c');
        flock($handle, LOCK_EX);

        return $handle;
    }
}
