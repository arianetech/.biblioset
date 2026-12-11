<?php

namespace App\Services;

use App\Models\User;
use App\Models\WebauthnCredential;
use Illuminate\Http\Request;
use Symfony\Component\Serializer\SerializerInterface;
use Webauthn\AttestationStatement\AttestationStatementSupportManager;
use Webauthn\AttestationStatement\NoneAttestationStatementSupport;
use Webauthn\AuthenticatorAssertionResponse;
use Webauthn\AuthenticatorAssertionResponseValidator;
use Webauthn\AuthenticatorAttestationResponse;
use Webauthn\AuthenticatorAttestationResponseValidator;
use Webauthn\AuthenticatorSelectionCriteria;
use Webauthn\CeremonyStep\CeremonyStepManagerFactory;
use Webauthn\CredentialRecord;
use Webauthn\Denormalizer\WebauthnSerializerFactory;
use Webauthn\PublicKeyCredential;
use Webauthn\PublicKeyCredentialCreationOptions;
use Webauthn\PublicKeyCredentialDescriptor;
use Webauthn\PublicKeyCredentialParameters;
use Webauthn\PublicKeyCredentialRequestOptions;
use Webauthn\PublicKeyCredentialRpEntity;
use Webauthn\PublicKeyCredentialUserEntity;

class WebauthnService
{
    private SerializerInterface $serializer;

    public function __construct()
    {
        $manager = new AttestationStatementSupportManager([new NoneAttestationStatementSupport]);
        $this->serializer = (new WebauthnSerializerFactory($manager))->create();
    }

    private function rpId(Request $request): string
    {
        return $request->getHost();
    }

    private function rp(Request $request): PublicKeyCredentialRpEntity
    {
        return PublicKeyCredentialRpEntity::create(config('app.name'), $this->rpId($request));
    }

    private function userEntity(User $user): PublicKeyCredentialUserEntity
    {
        return PublicKeyCredentialUserEntity::create(
            $user->email,
            hash('sha256', 'enspd-biblio-'.$user->id),
            $user->name,
        );
    }

    private function origins(Request $request): array
    {
        return [$request->getSchemeAndHttpHost()];
    }

    private function factory(Request $request): CeremonyStepManagerFactory
    {
        $factory = new CeremonyStepManagerFactory;
        $factory->setAllowedOrigins($this->origins($request));
        $factory->setSecuredRelyingPartyId([$this->rpId($request)]);

        return $factory;
    }

    public function optionsCreation(User $user, Request $request): array
    {
        $existantes = $user->webauthnCredentials->map(
            fn (WebauthnCredential $c) => PublicKeyCredentialDescriptor::create(
                PublicKeyCredentialDescriptor::CREDENTIAL_TYPE_PUBLIC_KEY,
                base64_decode($c->credential_id)
            )
        )->all();

        $options = PublicKeyCredentialCreationOptions::create(
            $this->rp($request),
            $this->userEntity($user),
            random_bytes(32),
            pubKeyCredParams: [
                PublicKeyCredentialParameters::createPk(-7),
                PublicKeyCredentialParameters::createPk(-257),
            ],
            attestation: PublicKeyCredentialCreationOptions::ATTESTATION_CONVEYANCE_PREFERENCE_NONE,
            authenticatorSelection: AuthenticatorSelectionCriteria::create(
                authenticatorAttachment: AuthenticatorSelectionCriteria::AUTHENTICATOR_ATTACHMENT_PLATFORM,
                userVerification: AuthenticatorSelectionCriteria::USER_VERIFICATION_REQUIREMENT_PREFERRED,
                residentKey: AuthenticatorSelectionCriteria::RESIDENT_KEY_REQUIREMENT_PREFERRED,
            ),
            excludeCredentials: $existantes,
        );

        $request->session()->put('webauthn_creation', $this->serializer->serialize($options, 'json'));

        return json_decode($this->serializer->serialize($options, 'json'), true);
    }

    public function verifierCreation(User $user, Request $request, string $json, ?string $nom): CredentialRecord
    {
        $optionsJson = $request->session()->pull('webauthn_creation');
        abort_unless($optionsJson, 422, 'Cérémonie expirée, veuillez réessayer.');

        $options = $this->serializer->deserialize($optionsJson, PublicKeyCredentialCreationOptions::class, 'json');
        $credential = $this->serializer->deserialize($json, PublicKeyCredential::class, 'json');

        abort_unless($credential->response instanceof AuthenticatorAttestationResponse, 422, 'Réponse invalide.');

        $validator = AuthenticatorAttestationResponseValidator::create($this->factory($request)->creationCeremony());

        return $validator->check($credential->response, $options, $this->rpId($request));
    }

    public function optionsDemande(Request $request, ?User $user): array
    {
        $autorisees = [];
        if ($user) {
            $autorisees = $user->webauthnCredentials->map(
                fn (WebauthnCredential $c) => PublicKeyCredentialDescriptor::create(
                    PublicKeyCredentialDescriptor::CREDENTIAL_TYPE_PUBLIC_KEY,
                    base64_decode($c->credential_id)
                )
            )->all();
        }

        $options = PublicKeyCredentialRequestOptions::create(
            random_bytes(32),
            rpId: $this->rpId($request),
            allowCredentials: $autorisees,
            userVerification: PublicKeyCredentialRequestOptions::USER_VERIFICATION_REQUIREMENT_PREFERRED,
        );

        $request->session()->put('webauthn_demande', $this->serializer->serialize($options, 'json'));

        return json_decode($this->serializer->serialize($options, 'json'), true);
    }

    public function verifierDemande(Request $request, string $json): array
    {
        $optionsJson = $request->session()->pull('webauthn_demande');
        abort_unless($optionsJson, 422, 'Cérémonie expirée, veuillez réessayer.');

        $options = $this->serializer->deserialize($optionsJson, PublicKeyCredentialRequestOptions::class, 'json');
        $credential = $this->serializer->deserialize($json, PublicKeyCredential::class, 'json');

        abort_unless($credential->response instanceof AuthenticatorAssertionResponse, 422, 'Réponse invalide.');

        $enregistree = WebauthnCredential::where('credential_id', base64_encode($credential->rawId))->first();
        abort_unless($enregistree, 422, 'Clé inconnue.');

        $record = $this->serializer->deserialize($enregistree->donnees, CredentialRecord::class, 'json');

        $validator = AuthenticatorAssertionResponseValidator::create($this->factory($request)->requestCeremony());
        $record = $validator->check(
            $record,
            $credential->response,
            $options,
            $this->rpId($request),
            hash('sha256', 'enspd-biblio-'.$enregistree->user_id),
        );

        $enregistree->update(['donnees' => $this->serializer->serialize($record, 'json')]);

        return [$enregistree->user, $enregistree];
    }

    public function serialiserRecord(CredentialRecord $record): string
    {
        return $this->serializer->serialize($record, 'json');
    }

    public static function disponible(): bool
    {
        return class_exists(PublicKeyCredential::class);
    }
}
