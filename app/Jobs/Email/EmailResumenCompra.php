<?php

namespace App\Jobs;

use App\Services\GestorEmailService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class EmailResumenCompra implements ShouldQueue
{
    use Queueable;

    public string $email;
    public string $nombre;

    /**
     * Create a new job instance.
     */
    public function __construct(string $email, string $nombre)
    {
        $this->email = $email;
        $this->nombre = $nombre;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {



    }
}
