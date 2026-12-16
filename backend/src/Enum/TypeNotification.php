<?php

namespace App\Enum;

enum TypeNotification: string
{
    case DEMANDE_ABONNEMENT = 'DEMANDE_ABONNEMENT';
    case ABONNEMENT_ACCEPTE = 'ABONNEMENT_ACCEPTE';
    case INVITATION_LOGEMENT = 'INVITATION_LOGEMENT';
    case DEMANDE_LOGEMENT = 'DEMANDE_LOGEMENT';
    case RATTACHEMENT_DEMANDE = 'RATTACHEMENT_DEMANDE';
    case RATTACHEMENT_ACCEPTE = 'RATTACHEMENT_ACCEPTE';
    case RATTACHEMENT_REFUSE = 'RATTACHEMENT_REFUSE';
    case PRET_RECU = 'PRET_RECU';
    case RESERVATION = 'RESERVATION';
    case RESERVATION_ANNULEE = 'RESERVATION_ANNULEE';
    case VENTE_CONCLUE = 'VENTE_CONCLUE';
    case EVALUATION_RECUE = 'EVALUATION_RECUE';
    case NOUVEAU_MESSAGE = 'NOUVEAU_MESSAGE';
    case LOOK_BROUILLON = 'LOOK_BROUILLON';
    case CONTENU_SUPPRIME = 'CONTENU_SUPPRIME';

    /**
     * Libellé français, qui sert de clé de traduction (translations/referentiels.*.yaml).
     */
    public function label(): string
    {
        return match ($this) {
            self::DEMANDE_ABONNEMENT   => 'Demande d\'abonnement',
            self::ABONNEMENT_ACCEPTE   => 'Abonnement accepté',
            self::INVITATION_LOGEMENT  => 'Invitation à un logement',
            self::DEMANDE_LOGEMENT     => 'Demande pour rejoindre un logement',
            self::RATTACHEMENT_DEMANDE => 'Demande de rattachement',
            self::RATTACHEMENT_ACCEPTE => 'Rattachement accepté',
            self::RATTACHEMENT_REFUSE  => 'Rattachement refusé',
            self::PRET_RECU            => 'Prêt reçu',
            self::RESERVATION          => 'Réservation',
            self::RESERVATION_ANNULEE  => 'Réservation annulée',
            self::VENTE_CONCLUE        => 'Vente conclue',
            self::EVALUATION_RECUE     => 'Évaluation reçue',
            self::NOUVEAU_MESSAGE      => 'Nouveau message',
            self::LOOK_BROUILLON       => 'Look repassé en brouillon',
            self::CONTENU_SUPPRIME     => 'Contenu supprimé',
        };
    }

    /**
     * @return list<string>
     */
    public static function valeurs(): array
    {
        return array_map(static fn (self $cas) => $cas->value, self::cases());
    }
}
