<?php
/**
 * Email Sending Helper
 * 
 * Handles email sending with support for multiple providers
 * Currently uses PHP mail() - can be extended for SES/Postmark/Mailgun
 */

class EmailSender {
    private $provider;
    private $config;
    
    public function __construct($provider = 'mail', $config = []) {
        $this->provider = $provider;
        $this->config = $config;
    }
    
    /**
     * Send email
     * 
     * @param string $to Recipient email
     * @param string $subject Email subject
     * @param string $body Email body (HTML)
     * @param string $from From email address
     * @param string $from_name From name
     * @return bool Success status
     */
    public function send($to, $subject, $body, $from = null, $from_name = null) {
        $from = $from ?? ($this->config['from_email'] ?? 'noreply@sparrowresearchlimited.co.uk');
        $from_name = $from_name ?? ($this->config['from_name'] ?? 'Sparrow Research Limited');
        
        switch ($this->provider) {
            case 'mail':
                return $this->sendViaMail($to, $subject, $body, $from, $from_name);
            case 'smtp':
                return $this->sendViaSMTP($to, $subject, $body, $from, $from_name);
            // Add more providers as needed: 'ses', 'postmark', 'mailgun'
            default:
                return $this->sendViaMail($to, $subject, $body, $from, $from_name);
        }
    }
    
    /**
     * Send via PHP mail() function
     */
    private function sendViaMail($to, $subject, $body, $from, $from_name) {
        $headers = "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
        $headers .= "From: $from_name <$from>\r\n";
        $headers .= "Reply-To: $from\r\n";
        
        return mail($to, $subject, $body, $headers);
    }
    
    /**
     * Send via SMTP (placeholder for future implementation)
     */
    private function sendViaSMTP($to, $subject, $body, $from, $from_name) {
        // TODO: Implement SMTP sending using PHPMailer or similar
        // For now, fallback to mail()
        return $this->sendViaMail($to, $subject, $body, $from, $from_name);
    }
    
    /**
     * Personalize email template
     * 
     * @param string $template Email template
     * @param array $variables Variables to replace
     * @return string Personalized template
     */
    public static function personalize($template, $variables) {
        foreach ($variables as $key => $value) {
            $template = str_replace('{' . $key . '}', $value, $template);
        }
        return $template;
    }
}
