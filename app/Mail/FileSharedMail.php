<?php

namespace App\Mail;

use App\Models\File;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class FileSharedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public File $file,
        public User $sender,
        public string $pdfContent,
        public string $pdfFilename
    ) {
    }

    public function build(): self
    {
        return $this->subject('Вам отправлен файл: ' . $this->file->name)
            ->view('emails.file-shared')
            ->attachData($this->pdfContent, $this->pdfFilename, [
                'mime' => 'application/pdf',
            ]);
    }
}
