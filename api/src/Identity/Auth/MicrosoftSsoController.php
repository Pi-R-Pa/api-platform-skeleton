<?php

declare(strict_types=1);

namespace App\Identity\Auth;

use App\Identity\Entity\User;
use App\Identity\Repository\UserRepositoryInterface;
use App\Identity\ValueObject\Email;
use App\Technical\Security\XssGuard;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class MicrosoftSsoController
{
    public function __construct(
        private readonly UserRepositoryInterface $userRepository,
        private readonly JWTTokenManagerInterface $jwtManager,
        private readonly HttpClientInterface $httpClient,
        private readonly XssGuard $xssGuard,
        private readonly string $microsoftClientId,
        private readonly string $microsoftClientSecret,
    ) {
    }

    #[Route('/auth/sso/microsoft', name: 'auth_sso_microsoft', methods: ['POST'])]
    public function __invoke(Request $request): JsonResponse
    {
        $data        = json_decode($request->getContent(), true);
        $code        = $data['code']        ?? null;
        $redirectUri = $data['redirectUri'] ?? null;

        if (!$code || !$redirectUri) {
            throw new BadRequestHttpException('Missing code or redirectUri parameter.');
        }

        $code        = $this->xssGuard->rejectHtml($code, 'code');
        $redirectUri = $this->xssGuard->rejectHtml($redirectUri, 'redirectUri');

        // Exchange authorization code for tokens
        $response = $this->httpClient->request('POST', 'https://login.microsoftonline.com/common/oauth2/v2.0/token', [
            'body' => [
                'client_id'     => $this->microsoftClientId,
                'client_secret' => $this->microsoftClientSecret,
                'code'          => $code,
                'redirect_uri'  => $redirectUri,
                'grant_type'    => 'authorization_code',
                'scope'         => 'openid email profile',
            ],
        ]);

        if (Response::HTTP_OK !== $response->getStatusCode()) {
            throw new BadRequestHttpException('Failed to exchange Microsoft authorization code.');
        }

        $tokens = $response->toArray();

        // Get user info from Microsoft Graph
        $userInfoResponse = $this->httpClient->request('GET', 'https://graph.microsoft.com/v1.0/me', [
            'headers' => [
                'Authorization' => 'Bearer ' . $tokens['access_token'],
            ],
        ]);

        if (Response::HTTP_OK !== $userInfoResponse->getStatusCode()) {
            throw new BadRequestHttpException('Failed to get Microsoft user info.');
        }

        $userInfo = $userInfoResponse->toArray();

        $microsoftId = $userInfo['id'];
        $emailStr    = $userInfo['mail'] ?? $userInfo['userPrincipalName'] ?? null;

        if (!$emailStr) {
            throw new BadRequestHttpException('No email found in Microsoft account.');
        }

        $email = Email::fromString($emailStr);

        // Find existing user by Microsoft ID or email
        $user = $this->userRepository->findByMicrosoftId($microsoftId);

        if (null === $user) {
            $user = $this->userRepository->findByEmail($email);
            if (null !== $user) {
                $user->linkMicrosoft($microsoftId);
                $this->userRepository->save($user);
            } else {
                $user = User::registerViaSso($email, microsoftId: $microsoftId);
                $this->userRepository->save($user);
            }
        }

        $token = $this->jwtManager->create($user);

        return new JsonResponse([
            'token' => $token,
            'user'  => [
                'uuid'  => $user->getUuid()->toString(),
                'email' => $user->getEmail()->toString(),
            ],
        ]);
    }
}
