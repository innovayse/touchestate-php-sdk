<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use TouchEstate\Sdk\Facades\TouchEstate;
use TouchEstate\Sdk\TouchEstateClient;
use TouchEstate\Sdk\Exception\AuthenticationException;
use TouchEstate\Sdk\Exception\RateLimitException;
use TouchEstate\Sdk\Exception\InvalidRequestException;
use TouchEstate\Sdk\Exception\ServerException;

/**
 * Contacts Controller Example
 *
 * Shows how to use TouchEstate SDK for contacts management in Laravel
 */
class ContactsController extends Controller
{
    /**
     * Display paginated list of contacts
     *
     * @param Request $request
     * @return \Illuminate\View\View
     */
    public function index(Request $request)
    {
        try {
            $contacts = TouchEstate::contacts()->list([
                'page' => $request->input('page', 1),
                'pageSize' => 50,
            ]);

            return view('contacts.index', compact('contacts'));

        } catch (AuthenticationException $e) {
            Log::error('TouchEstate auth failed', ['error' => $e->getMessage()]);
            return back()->with('error', 'Service unavailable');

        } catch (RateLimitException $e) {
            Log::warning('TouchEstate rate limited');
            return back()->with('error', 'Too many requests, try later');

        } catch (ServerException $e) {
            Log::error('TouchEstate server error', ['error' => $e->getMessage()]);
            return back()->with('error', 'Service temporarily unavailable');

        } catch (\Exception $e) {
            Log::error('TouchEstate error', ['error' => $e->getMessage()]);
            return back()->with('error', 'Failed to fetch contacts');
        }
    }

    /**
     * Constructor with dependency injection
     *
     * @param TouchEstateClient $client
     */
    public function __construct(private TouchEstateClient $client) {}

    /**
     * Display contact details by ID
     *
     * @param string $id Contact ID (UUID)
     * @return \Illuminate\View\View
     */
    public function show(string $id)
    {
        try {
            $contact = $this->client->contacts()->retrieve($id);

            return view('contacts.show', compact('contact'));

        } catch (InvalidRequestException $e) {
            abort(404, 'Contact not found');
        }
    }

    /**
     * Get contacts as JSON (API endpoint)
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function api(Request $request)
    {
        try {
            $contacts = TouchEstate::contacts()->list([
                'page' => $request->input('page', 1),
                'pageSize' => $request->input('pageSize', 50),
            ]);

            return response()->json($contacts);

        } catch (AuthenticationException $e) {
            return response()->json(['error' => 'Authentication failed'], 401);

        } catch (RateLimitException $e) {
            return response()->json(['error' => 'Rate limit exceeded'], 429);

        } catch (ServerException $e) {
            return response()->json(['error' => 'Service unavailable'], 503);

        } catch (\Exception $e) {
            return response()->json(['error' => 'Internal error'], 500);
        }
    }

    /**
     * Get single contact as JSON (API endpoint)
     *
     * @param string $id Contact ID
     * @return \Illuminate\Http\JsonResponse
     */
    public function apiShow(string $id)
    {
        try {
            $contact = TouchEstate::contacts()->retrieve($id);

            return response()->json($contact);

        } catch (InvalidRequestException $e) {
            return response()->json(['error' => 'Contact not found'], 404);

        } catch (\Exception $e) {
            return response()->json(['error' => 'Internal error'], 500);
        }
    }

    /**
     * Search contacts with filters (API endpoint)
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function search(Request $request)
    {
        try {
            $contacts = TouchEstate::contacts()->list([
                'page' => $request->input('page', 1),
                'pageSize' => 20,
                // Add additional filters when available:
                // 'search' => $request->input('q'),
                // 'contactType' => $request->input('type'),
                // 'status' => $request->input('status'),
            ]);

            return response()->json([
                'success' => true,
                'data' => $contacts['items'],
                'pagination' => [
                    'page' => $contacts['pageNumber'],
                    'pageSize' => $contacts['pageSize'],
                    'totalCount' => $contacts['totalCount'],
                    'totalPages' => $contacts['totalPages'],
                    'hasNextPage' => $contacts['hasNextPage'],
                    'hasPreviousPage' => $contacts['hasPreviousPage'],
                ],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Failed to search contacts'
            ], 500);
        }
    }

    /**
     * Export contacts to CSV file
     *
     * @return \Illuminate\Http\Response
     */
    public function export()
    {
        try {
            $allContacts = [];
            $page = 1;
            $pageSize = 100; // Maximum allowed

            do {
                $response = TouchEstate::contacts()->list([
                    'page' => $page,
                    'pageSize' => $pageSize,
                ]);

                $allContacts = array_merge($allContacts, $response['items']);
                $page++;

            } while ($response['hasNextPage']);

            // Generate CSV
            $csv = "Name,Email,Phone,Type,Status\n";
            foreach ($allContacts as $contact) {
                $csv .= sprintf(
                    "%s,%s,%s,%s,%s\n",
                    $contact['firstName'] . ' ' . $contact['lastName'],
                    $contact['email'] ?? '',
                    $contact['phoneNumber'] ?? '',
                    $contact['contactType'] ?? '',
                    $contact['status'] ?? ''
                );
            }

            return response($csv, 200)
                ->header('Content-Type', 'text/csv')
                ->header('Content-Disposition', 'attachment; filename="contacts.csv"');

        } catch (\Exception $e) {
            Log::error('Contacts export failed', ['error' => $e->getMessage()]);
            return back()->with('error', 'Failed to export contacts');
        }
    }

    /**
     * Sync contacts to local database
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function sync()
    {
        try {
            $page = 1;
            $synced = 0;

            do {
                $response = TouchEstate::contacts()->list([
                    'page' => $page,
                    'pageSize' => 100,
                ]);

                foreach ($response['items'] as $contact) {
                    // Update or create in local database
                    // \App\Models\Contact::updateOrCreate(
                    //     ['touchestate_id' => $contact['id']],
                    //     [
                    //         'first_name' => $contact['firstName'],
                    //         'last_name' => $contact['lastName'],
                    //         'email' => $contact['email'],
                    //         'phone' => $contact['phoneNumber'],
                    //         'type' => $contact['contactType'],
                    //         'status' => $contact['status'],
                    //     ]
                    // );
                    $synced++;
                }

                $page++;

            } while ($response['hasNextPage']);

            Log::info('Contacts synced successfully', ['count' => $synced]);
            return back()->with('success', "Synced {$synced} contacts");

        } catch (\Exception $e) {
            Log::error('Contacts sync failed', ['error' => $e->getMessage()]);
            return back()->with('error', 'Failed to sync contacts');
        }
    }
}
