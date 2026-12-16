<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Dilempar saat driver hari libur (apapun providernya) gagal
 * mengambil atau membaca data dari sumber eksternal.
 */
class HolidayProviderException extends RuntimeException {}
