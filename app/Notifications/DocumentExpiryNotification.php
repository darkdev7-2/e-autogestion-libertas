<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use App\Notifications\Channels\SmsChannel;
use App\Notifications\Channels\WhatsAppChannel;

class DocumentExpiryNotification extends Notification
{
    use Queueable;

    protected $echeance;
    protected $typeRappel; // J-30, J-7, J0, J+3

    /**
     * Create a new notification instance.
     */
    public function __construct($echeance, $typeRappel)
    {
        $this->echeance = $echeance;
        $this->typeRappel = $typeRappel;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        // 9.6.1 MVP Strategy
        return match ($this->typeRappel) {
            'J-30' => ['mail'], // Email systématique
            'J-7' => ['mail', SmsChannel::class, WhatsAppChannel::class], // SMS + Email + WA
            'J0' => [SmsChannel::class, WhatsAppChannel::class], // SMS + WA priority
            'J+3' => ['mail', WhatsAppChannel::class], // Email + WA
            default => ['mail'],
        };
    }

    public function toSms(object $notifiable): string
    {
        $vehicle = $this->echeance->vehicle;
        $docType = strtoupper(substr($this->echeance->document->type, 0, 10)); // Shorten type
        $immat = $vehicle->immatriculation;
        $date = \Carbon\Carbon::parse($this->echeance->date_echeance)->format('d/m');

        return match ($this->typeRappel) {
            'J-7' => "Autosûr: Votre doc {$docType} ({$immat}) expire le {$date}. Pensez a renouveler !",
            'J0' => "URGENT Autosûr: Doc {$docType} ({$immat}) expire AUJOURD'HUI. Evitez les penalites !",
            default => "Autosûr: Rappel echeance {$docType} ({$immat}) le {$date}.",
        };
    }

    public function toWhatsApp(object $notifiable): string
    {
        $vehicle = $this->echeance->vehicle;
        $docType = $this->echeance->document->type; // Full name
        $immat = $vehicle->immatriculation;
        $date = \Carbon\Carbon::parse($this->echeance->date_echeance)->format('d/m/Y');

        // Emojis for WhatsApp
        $alert = "⚠️";
        if ($this->typeRappel === 'J0')
            $alert = "🚨";
        if ($this->typeRappel === 'J-30')
            $alert = "📅";

        return "{$alert} *Rappel Autosûr*\n\nVotre document *{$docType}* pour le véhicule *{$immat}* expire le *{$date}*.\n\nConnectez-vous pour le renouveler : " . route('login');
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $data = $this->buildVariables();
        $template = $this->getTemplate($this->typeRappel);

        $subject = $this->replaceVariables($template['subject'], $data);
        $body = $this->replaceVariables($template['body'], $data);

        return (new MailMessage)
            ->subject($subject)
            ->greeting("Bonjour {$data['{NOM_CLIENT}']},")
            ->line($body)
            ->action('Accéder à mon espace', $data['{LIEN_CONNEXION}'])
            ->line('Cordialement,')
            ->line('L\'équipe Autosûr Admin');
    }

    protected function buildVariables()
    {
        $vehicle = $this->echeance->vehicle;
        $document = $this->echeance->document;
        $client = $this->echeance->client;
        $expiryDate = \Carbon\Carbon::parse($this->echeance->date_echeance);

        return [
            '{NOM_CLIENT}' => $client->name,
            '{IMMATRICULATION}' => $vehicle->immatriculation,
            '{TYPE_DOCUMENT}' => str_replace('_', ' ', ucfirst($document->type)),
            '{DATE_FIN}' => $expiryDate->format('d/m/Y'),
            '{LIEN_CONNEXION}' => route('login'),
            '{DATE_DEBUT}' => $document->start_date ? \Carbon\Carbon::parse($document->start_date)->format('d/m/Y') : 'N/A',
        ];
    }

    protected function replaceVariables($text, $data)
    {
        return str_replace(array_keys($data), array_values($data), $text);
    }

    protected function getTemplate($type)
    {
        // 9.4 Types
        // J-30, J-7, J0, J+3
        // We can customize messages per type if needed. For now, generic expiry message.

        $subject = 'Rappel – Votre {TYPE_DOCUMENT} pour le véhicule {IMMATRICULATION} expire le {DATE_FIN}';

        $urgency = '';
        if ($type === 'J-7')
            $urgency = 'C\'est un rappel rapproché. ';
        if ($type === 'J0')
            $urgency = 'C\'est le jour J ! ';
        if ($type === 'J+3')
            $urgency = 'Votre document est expiré depuis 3 jours. ';

        $body = "{$urgency}Votre {TYPE_DOCUMENT} pour le véhicule {IMMATRICULATION} arrive à échéance le {DATE_FIN}. Merci de prendre les dispositions nécessaires afin d’éviter toute interruption.";

        if ($type === 'J+3') {
            $subject = 'URGENT – Votre {TYPE_DOCUMENT} est expiré ({IMMATRICULATION})';
        }

        return ['subject' => $subject, 'body' => $body];
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'echeance_id' => $this->echeance->id,
            'vehicle_id' => $this->echeance->vehicle_id,
            'document_id' => $this->echeance->document_id,
            'type_rappel' => $this->typeRappel,
        ];
    }
}
