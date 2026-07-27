<?php

namespace App\Support;

class Declaration
{
    /**
     * Version of the declaration wording currently in force.
     *
     * Every acceptance records the version that was shown, so which text a
     * given employee agreed to stays provable after the wording is revised.
     * Bump this whenever any block below changes -- never edit a block in
     * place, or historical acceptances start pointing at wording nobody saw.
     */
    public const VERSION = '2026-07-28';

    /**
     * The consent blocks an employee must accept, in display order.
     *
     * Each is acknowledged separately rather than under one blanket tick:
     * background investigation and data-privacy consent are distinct
     * authorisations under the Data Privacy Act, and a single checkbox makes
     * it impossible to show which one was actually given.
     *
     * @return array<string, array{title: string, body: string, confirm: string}>
     */
    public static function blocks(): array
    {
        return [
            'truthfulness' => [
                'title' => 'Declaration of Truthfulness',
                'body' => 'I certify that all information I have provided in this Employee Information Sheet and in all documents submitted to the Company is true, complete, and accurate to the best of my knowledge. I understand that any material omission, falsification, or misrepresentation may result in the rejection of my application or, if discovered after employment has commenced, may constitute grounds for disciplinary action, including dismissal, in accordance with applicable laws and Company policies.',
                'confirm' => 'I certify that the information I have provided is true, complete, and accurate.',
            ],
            'background_investigation' => [
                'title' => 'Authorization for Background Investigation',
                'body' => "I authorize the Company, or its duly authorized representatives, to verify information relevant to my application and employment, including my employment history, educational qualifications, professional licenses or certifications, and character or professional references.\n\nI authorize my previous employers, educational institutions, professional organizations, and the persons I have identified as references to disclose factual information relating to my qualifications and employment history for this purpose.\n\nThis authorization does not permit the disclosure of information prohibited by applicable law, and any verification shall be conducted only to the extent reasonably necessary for recruitment, hiring, or employment administration.",
                'confirm' => 'I authorize the Company to conduct reasonable background verification as described above.',
            ],
            'data_privacy' => [
                'title' => 'Data Privacy Consent',
                'body' => "I acknowledge that the Company will collect, use, store, and process my personal information for legitimate employment-related purposes, including recruitment, hiring, personnel administration, payroll, benefits administration, compliance with legal obligations, and, if hired, the management of my employment.\n\nI understand that my personal information will be processed in accordance with Republic Act No. 10173 (Data Privacy Act of 2012), its Implementing Rules and Regulations, and the Company's Data Privacy Policy.\n\nWhere necessary for legitimate employment purposes, I understand that my information may be shared with government agencies, payroll providers, benefit administrators, insurers, professional advisers, background verification providers, and other authorized third parties, subject to appropriate safeguards and applicable law.\n\nI understand that, subject to the requirements and limitations under the Data Privacy Act, I may exercise my rights as a data subject, including the rights to be informed, access, correct, object where applicable, and request deletion of my personal data by contacting the Company's designated Data Protection Officer.",
                'confirm' => 'I voluntarily provide my personal information for employment-related purposes.',
            ],
        ];
    }

    /**
     * The closing acknowledgment shown immediately above the submit button.
     *
     * @return array{title: string, intro: string, points: list<string>}
     */
    public static function acknowledgment(): array
    {
        return [
            'title' => 'Employee Acknowledgment',
            'intro' => 'By clicking "SUBMIT", I confirm that:',
            'points' => [
                'I have read and understood this Employee Information Sheet.',
                'The information I have provided is complete and accurate.',
                'I voluntarily provide my personal information for employment-related purposes.',
                'I authorize the Company to conduct reasonable background verification as described above.',
            ],
        ];
    }

    /**
     * Keys every acceptance must contain, used to validate a submission.
     *
     * @return list<string>
     */
    public static function requiredConsents(): array
    {
        return array_keys(self::blocks());
    }
}
