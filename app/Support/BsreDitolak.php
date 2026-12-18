<?php

namespace App\Support;

use RuntimeException;

/** Pesannya aman ditampilkan ke pengguna. */
class BsreDitolak extends RuntimeException
{
    /** @var bool true bila ikut dihitung sebagai percobaan passphrase yang gagal */
    public $hitungPercobaan;

    public function __construct($pesan, $hitungPercobaan)
    {
        parent::__construct($pesan);
        $this->hitungPercobaan = $hitungPercobaan;
    }
}
