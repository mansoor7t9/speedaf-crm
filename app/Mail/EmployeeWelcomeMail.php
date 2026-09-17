<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class EmployeeWelcomeMail extends Mailable
{
    use Queueable, SerializesModels;

    public User $employee;
    public string $plainPassword;
    public string $loginUrl;

    public function __construct(User $employee, string $plainPassword)
    {
        $this->employee = $employee;
        $this->plainPassword = $plainPassword;
        $this->loginUrl = url('/login');
    }

    public function build()
    {
        return $this->subject('Your Speedaf CRM account has been created')
            ->view('emails.employee-welcome');
    }
}
