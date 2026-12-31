<?php

namespace App\Modules\Payment\Contracts;

use RuntimeException;

/** Gateway tidak bisa dihubungi atau menolak permintaan. */
class GatewayFailure extends RuntimeException {}
