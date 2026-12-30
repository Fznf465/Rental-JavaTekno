<?php

namespace App\Exceptions;

use RuntimeException;

/** Gagal mengirim pesan WhatsApp (jaringan, token, atau ditolak layanan). */
class WhatsappException extends RuntimeException {}
