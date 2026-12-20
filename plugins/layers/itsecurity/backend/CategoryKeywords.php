<?php

declare(strict_types=1);

namespace CommonSight\Plugin\ItsecurityLayer;

use CommonSight\Model\Item\AdvisoryCategory;

/**
 * The keywords that tell what of a private person an advisory concerns (Q-IT-12). The list is the one of the
 * requirement: a new keyword is a change of Q-IT-12. Categories are checked in the order written here, and the first
 * with a keyword in the title wins.
 */
final class CategoryKeywords
{
    /**
     * Category => keywords. A keyword is found at the beginning of a word, so that plurals and compounds count
     * ("Router" in "Routern", "Phishing" in "Phishingwelle"). One with a leading "=" must be the whole word, because
     * it begins other words that mean something else ("Opera" in "Operation", "NAS" in "NASA").
     *
     * @var array<string, list<string>>
     */
    private const KEYWORDS = [
        'mobile' => ['Android', 'Apple iOS', 'iPadOS', 'iPhone', 'iPad', 'watchOS', 'Smartphone', 'Handy', '=Tablet', '=Tablets'],
        'browser' => ['Chrome', 'Chromium', 'Firefox', 'Microsoft Edge', 'Safari', '=Opera', '=Brave', 'Vivaldi', 'Internet Explorer', 'Samsung Internet', 'DuckDuckGo', 'Browser'],
        'computer' => ['Windows', 'macOS', 'Linux', 'Ubuntu', 'Debian', 'Fedora', 'openSUSE', 'ChromeOS', 'Microsoft Patchday', 'Computer', 'Notebook', '=BIOS', 'UEFI', 'Display Driver', 'Grafiktreiber'],
        'network' => ['Router', 'FRITZ', 'DrayTek', 'TP-Link', 'Netgear', 'D-Link', 'WLAN', 'Repeater', '=NAS', 'Synology', 'QNAP', 'Drucker'],
        'smarthome' => ['Smart Home', 'Smart-Home', 'Smarthome', 'Smart-TV', 'Smart TV', 'Kamera', 'Überwachungskamera', 'Webcam', '=Alexa', 'Philips Hue', 'Homematic', 'Home Assistant', 'Shelly'],
        'payment' => ['Banking', 'Bank', 'PayPal', 'Kreditkarte', 'Zahlung', 'Klarna', 'TWINT'],
        'accounts' => ['Phishing', 'Passwort', 'Passwörter', 'Kennwort', 'Kennwörter', 'Konto', 'Konten', 'Datenleck', 'Datenpanne', 'Datendiebstahl', 'Betrug', 'Betrüger', 'Erpress', 'Fake'],
        'apps' => [
            'Microsoft Office', 'Microsoft 365', 'Microsoft Word', 'Microsoft Outlook', '=Excel', 'PowerPoint', 'OneNote', 'LibreOffice', 'OpenOffice',
            'Thunderbird', 'WhatsApp', '=Signal', 'Telegram', 'Skype', '=Zoom', 'Microsoft Teams', 'Adobe', 'Acrobat', 'Foxit', 'VLC', '7-Zip', 'WinRAR',
            'GIMP', 'iTunes', '=Steam', 'KeePass', 'Zone Alarm', 'AutoUpdate',
        ],
    ];

    /** The category of an advisory with this title; null: nothing a private person uses is named. */
    public function categoryOf(string $title): ?AdvisoryCategory
    {
        foreach (self::KEYWORDS as $category => $keywords) {
            foreach ($keywords as $keyword) {
                if (preg_match(self::pattern($keyword), $title) === 1) {
                    return AdvisoryCategory::from($category);
                }
            }
        }

        return null;
    }

    /**
     * Case-insensitive, and never inside a word: "Office" is not in "LibreOffice", "Bank" not in "Brandbank". After
     * the keyword the word may go on, unless the keyword is marked as a whole word.
     */
    private static function pattern(string $keyword): string
    {
        $whole = str_starts_with($keyword, '=');
        $word = $whole ? substr($keyword, 1) : $keyword;

        return '~(?<![\p{L}\p{N}_])' . preg_quote($word, '~') . ($whole ? '(?![\p{L}\p{N}_])' : '') . '~iu';
    }
}
