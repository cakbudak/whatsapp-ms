<?php

namespace App\DataFixtures;

use App\Entity\WhatsappAccount;
use App\Entity\WhatsappContact;
use App\Entity\WhatsappPhoneNumber;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class AppFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        // WhatsApp Account
        $account = new WhatsappAccount();
        $account->setTeamId(1);
        $account->setMetaBusinessAccountId('100000000000002');
        $account->setAccessToken('REDACTED_META_TOKEN');
        $account->setPhoneNumberId('100000000000001');
        $account->setStatus('active');
        $account->setWebhookVerifyToken('your_webhook_verify_token');
        $manager->persist($account);

        // Phone Number
        $phoneNumber = new WhatsappPhoneNumber();
        $phoneNumber->setWhatsappAccountId(1);
        $phoneNumber->setMetaPhoneNumberId('100000000000001');
        $phoneNumber->setDisplayPhoneNumber('+1234567890');
        $phoneNumber->setIsDefault(true);
        $phoneNumber->setStatus('active');
        $manager->persist($phoneNumber);

        // Test Contact
        $contact = new WhatsappContact();
        $contact->setTeamId(1);
        $contact->setWaId('1234567890');
        $contact->setDisplayName('Test User');
        $contact->setOptInStatus('opted_in');
        $contact->setLastInteractionAt(new \DateTime());
        $manager->persist($contact);

        $manager->flush();
    }
}
