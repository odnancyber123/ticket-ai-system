<?php

namespace App\Exceptions;

use RuntimeException;

class OptimisticLockException extends RuntimeException
{
    public function __construct(string $message = 'Tiket ini telah diperbarui oleh petugas lain. Muat ulang halaman untuk melihat data terbaru sebelum menyimpan perubahan.')
    {
        parent::__construct($message);
    }
}
