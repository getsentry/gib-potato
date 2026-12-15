<?php
declare(strict_types=1);

namespace App\Http;

use Cake\Chronos\Chronos;
use Lcobucci\JWT\Encoding\JoseEncoder;
use Lcobucci\JWT\Token\Parser;
use function Cake\Core\env;
use function Sentry\logger;

class GoogleClient
{
    protected const string AUTH_URL = 'https://accounts.google.com/o/oauth2/v2/auth';
    protected const string TOKEN_URL = 'https://oauth2.googleapis.com/token';
    protected const string EVENTS_URL = 'https://www.googleapis.com/calendar/v3/calendars/primary/events';
    protected const string SCOPES = 'openid https://www.googleapis.com/auth/userinfo.email '
        . 'https://www.googleapis.com/auth/calendar.events.readonly';

    protected readonly Client $client;

    /**
     * Constructor.
     */
    public function __construct()
    {
        $this->client = new Client();
    }

    /**
     * @param string $state The state Google sends back to the redirect URI.
     * @param string|null $loginHint The email address to preselect.
     * @return string
     * @see https://developers.google.com/identity/protocols/oauth2/web-server#creatingclient
     */
    public function getAuthorizationUrl(string $state, ?string $loginHint): string
    {
        return $this->client->buildUrl(self::AUTH_URL, [
            'client_id' => env('GOOGLE_CLIENT_ID'),
            'redirect_uri' => env('GOOGLE_REDIRECT_URI'),
            'response_type' => 'code',
            'scope' => self::SCOPES,
            'access_type' => 'offline',
            'prompt' => 'consent',
            'state' => $state,
            'login_hint' => $loginHint,
        ]);
    }

    /**
     * @param string $code The authorization code.
     * @return array The token, with the email of the Google account and whether all scopes were granted.
     * @see https://developers.google.com/identity/protocols/oauth2/web-server#exchange-authorization-code
     * @see https://developers.google.com/identity/openid-connect/openid-connect#obtainuserinfo
     */
    public function exchangeCode(string $code): array
    {
        $response = $this->client->post(self::TOKEN_URL, [
            'client_id' => env('GOOGLE_CLIENT_ID'),
            'client_secret' => env('GOOGLE_CLIENT_SECRET'),
            'redirect_uri' => env('GOOGLE_REDIRECT_URI'),
            'grant_type' => 'authorization_code',
            'code' => $code,
        ]);

        if ($response->isSuccess()) {
            $token = $response->getJson();

            $parser = new Parser(new JoseEncoder());
            /** @var \Lcobucci\JWT\Token\Plain $jwt */
            $jwt = $parser->parse($token['id_token']);
            $token['email'] = $jwt->claims()->get('email');
            $token['scopes_granted'] = array_diff(explode(' ', self::SCOPES), explode(' ', $token['scope'])) === [];

            return $token;
        }

        logger()->warn(
            'Google API error: '
                . 'https://developers.google.com/identity/protocols/oauth2/web-server#exchange-authorization-code',
            attributes: [
                'google_response' => $response->getJson(),
            ],
        );

        return [];
    }

    /**
     * @param string $refreshToken The refresh token.
     * @return array
     * @see https://developers.google.com/identity/protocols/oauth2/web-server#offline
     */
    public function refreshAccessToken(string $refreshToken): array
    {
        $response = $this->client->post(self::TOKEN_URL, [
            'client_id' => env('GOOGLE_CLIENT_ID'),
            'client_secret' => env('GOOGLE_CLIENT_SECRET'),
            'grant_type' => 'refresh_token',
            'refresh_token' => $refreshToken,
        ]);

        if ($response->isSuccess()) {
            return $response->getJson();
        }

        logger()->warn(
            'Google API error: https://developers.google.com/identity/protocols/oauth2/web-server#offline',
            attributes: [
                'google_response' => $response->getJson(),
            ],
        );

        return [];
    }

    /**
     * @param string $accessToken The access token.
     * @param \Cake\Chronos\Chronos $start The start of the range.
     * @param \Cake\Chronos\Chronos $end The end of the range.
     * @return array|null The out of office events, null if the calendar couldn't be read.
     * @see https://developers.google.com/calendar/api/v3/reference/events/list
     */
    public function getOutOfOfficeEvents(string $accessToken, Chronos $start, Chronos $end): ?array
    {
        $response = $this->client->get(self::EVENTS_URL, [
            'eventTypes' => 'outOfOffice',
            'singleEvents' => 'true',
            'timeMin' => $start->toRfc3339String(),
            'timeMax' => $end->toRfc3339String(),
        ], [
            'headers' => [
                'Authorization' => 'Bearer ' . $accessToken,
            ],
        ]);

        if ($response->isSuccess()) {
            return $response->getJson()['items'];
        }

        logger()->warn(
            'Google API error: https://developers.google.com/calendar/api/v3/reference/events/list',
            attributes: [
                'time_min' => $start->toRfc3339String(),
                'time_max' => $end->toRfc3339String(),
                'google_response' => $response->getJson(),
            ],
        );

        return null;
    }
}
