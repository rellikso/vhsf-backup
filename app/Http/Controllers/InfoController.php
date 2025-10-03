<?php

namespace App\Http\Controllers;

use App\Models\ContentRemovals;
use App\Models\ContactRequests;
use App\Models\DMCARequests;
use App\Models\Reels;
use App\Models\User;
use App\Models\Videos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Mail;

class InfoController extends Controller
{
    public function contentRemovalForm(Request $request) {
        $route = Route::current()->parametersWithoutNulls();

        if (array_key_exists('slugData', $route)) {
            $route = explode('/', $route['slugData']);

            if (!in_array($route[0], ['video', 'reel']) || (array_key_exists(1, $route) && !preg_match('#[^/]+-[1-9]+[0-9]*$#siu', $route[1])))
                abort(404);

            if (in_array($route[0], ['video', 'reel'])) {
                if (!array_key_exists(1, $route) || (array_key_exists(1, $route) && !preg_match('#[^/]+-[1-9]+[0-9]*$#siu', $route[1]))) {
                    abort(404);
                } else {
                    $slug = preg_split('/-(?=\d+$)/iu', $route[1], -1, PREG_SPLIT_NO_EMPTY);
                    $request->merge([
                        $route[0] . '_id' => $slug[1],
                    ]);

                    unset($route[1]);
                }
            } else {
                abort(404);
            }

            unset($route[0]);

            if (!empty($route))
                abort(404);
        }

        $pageTitle = 'Content removal - ' . setting('site.title');

        $viewData = compact('pageTitle');

        $user = $request->user();

        if ($user) {
            $user->toArray();
            $viewData['user'] = $user;
        }

        if ($request->has('video_id') && $request->video_id) {
            $video = Videos::find($request->video_id)
                ->toArray();
            $videoURL = env('APP_URL') . '/video/' . $video['slug'];
            $viewData['videoURL'] = $videoURL;
        }

        if ($request->has('reel_id') && $request->reel_id) {
            $reel = Reels::find($request->reel_id)
                ->toArray();
            $videoURL = env('APP_URL') . '/reel/' . $reel['slug'];
            $viewData['videoURL'] = $videoURL;
        }

        return view('info.contentRemoval', $viewData);
    }

    public function contactForm(Request $request) {
        $pageTitle = 'Contact Us - ' . setting('site.title');

        $viewData = compact('pageTitle');

        $user = $request->user();

        if ($user) {
            $user->toArray();
            $viewData['user'] = $user;
        }

        return view('info.contact', $viewData);
    }

    public function dmcaForm(Request $request) {
        $pageTitle = 'DMCA Takedown - ' . setting('site.title');

        $viewData = compact('pageTitle');

        $user = $request->user();

        if ($user) {
            $user->toArray();
            $viewData['user'] = $user;
        }

        return view('info.dmcaForm', $viewData);
    }

    public function contentRemovalSend(Request $request) {
        $regex = '/^(https?:\/\/)?([\da-z\.-]+)\.([a-z\.]{2,6})([\/\w \.-]*)*\/?$/';

        $rules = [
            '_token' => 'required',
            'legalNameFirst' => 'required|string|max:255',
            'legalNameSecond' => 'required|string|max:255',
            'email' => 'required|string|email|max:255',
            'confirmEmail' => 'required|string|email|max:255|same:email',
            'url' => 'required|array|min:1',
            'url.*' => 'required|regex:' . $regex,
        ];

        $validator = validator($request->all(), $rules);

        if ($validator->fails()) {
            return back()
                ->withErrors($validator)
                ->withInput();
        } else {
            $contentRemoval = new ContentRemovals();

            $contentRemoval->email = $request->email;
            $contentRemoval->legal_name_first = $request->legalNameFirst;
            $contentRemoval->legal_name_second = $request->legalNameSecond;

            if ($request->has('checkOwner'))
                $contentRemoval->check_owner = $request->checkOwner;

            if ($request->has('checkSure'))
                $contentRemoval->check_sure = $request->checkSure;

            $contentRemoval->url = implode("\n", $request->url);

            if ($request->has('nonconsensual'))
                $contentRemoval->nonconsensual = $request->nonconsensual;

            $contentRemoval->additional_information = $request->additionalInformation;

            $templateData = $contentRemoval->attributesToArray();

            if (Auth::id())
                $contentRemoval->user_id = Auth::id();

            if ($contentRemoval->saveOrFail()) {
                $templateData['id'] = $contentRemoval->id;

                Mail::send('email.info.contentRemoval', ['data' => $templateData], function($message) {
                  $message->to(setting('site.contact_email'));
                  $message->subject('Content Removal Request notification');
                });

                return back()
                  ->with('success', 'Your Content Removal request has been successfully sent.');
            } else {
                return back()
                    ->with('error', 'Your Content Removal request hasn\'t been sent. Please try again later.')
                    ->withInput();
            }
        }
    }

    public function contactSend(Request $request) {
        $rules = [
            '_token' => 'required',
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255',
        ];


        $validator = validator($request->all(), $rules);

        if ($validator->fails()) {
            return back()
                ->withErrors($validator)
                ->withInput();
        } else {
            $contactRequest = new ContactRequests();

            $contactRequest->email = $request->email;
            $contactRequest->name = $request->name;

            if ($request->has('type'))
                $contactRequest->type = $request->type;

            if ($request->has('message'))
                $contactRequest->message = $request->message;

            $templateData = $contactRequest->attributesToArray();

            if (Auth::id())
                $contactRequest->user_id = Auth::id();

            if ($contactRequest->saveOrFail()) {
                $templateData['id'] = $contactRequest->id;

                Mail::send('email.info.contactRequest', ['data' => $templateData], function($message) {
                    $message->to(setting('site.contact_email'));
                    $message->subject('Contact Request notification');
                });

                return back()
                    ->with('success', 'Your Contact request has been successfully sent.');
            } else {
                return back()
                    ->with('error', 'Your Contact request hasn\'t been sent. Please try again later.')
                    ->withInput();
            }

        }
    }

    public function dmcaSend(Request $request) {
        $regex = '/^(https?:\/\/)?([\da-z\.-]+)\.([a-z\.]{2,6})([\/\w \.-]*)*\/?$/';

        $rules = [
            '_token' => 'required',
            'url' => 'required|array|min:1',
            'url.*' => 'required|regex:' . $regex,
            'firstName' => 'required|string|max:255',
            'lastName' => 'required|string|max:255',
            'fullName' => 'required|string|max:255',
            'address' => 'required|string|max:255',
            'copyrightHolder' => 'required|string|max:255',
            'city' => 'required|string|max:255',
            'state' => 'required|string|max:255',
            'zip' => 'required|regex:/^(?:(\d{5})(?:[ \-](\d{4}))?)$/i',
            'phone' => 'required|regex:/^\+?([0-9]{1,2})\)?[-. ]?(\(?\d{3}\)?[\- ]?)?[\d\- ]{6,22}$/|min:7|max:22',
            'email' => 'required|string|email|max:255',
        ];

        $validator = validator($request->all(), $rules);

        if ($validator->fails()) {
            return back()
                ->withErrors($validator)
                ->withInput();
        } else {
            $DMCARequest = new DMCARequests();

            $DMCARequest->url = implode("\n", $request->url);

            if ($request->has('description'))
                $DMCARequest->description = $request->description;

            $DMCARequest->first_name = $request->firstName;
            $DMCARequest->last_name = $request->lastName;
            $DMCARequest->full_name = $request->fullName;
            $DMCARequest->address = $request->address;
            $DMCARequest->copyright_holder = $request->copyrightHolder;
            $DMCARequest->city = $request->city;
            $DMCARequest->state = $request->state;

            if ($request->has('country'))
                $DMCARequest->country = $request->country;

            $DMCARequest->zip = $request->zip;
            $DMCARequest->phone = $request->phone;
            $DMCARequest->email = $request->email;

            if ($request->has('checkOwner'))
                $DMCARequest->check_owner = $request->checkOwner;

            if ($request->has('checkSure'))
                $DMCARequest->check_sure = $request->checkSure;

            if ($request->has('checkLiability'))
                $DMCARequest->check_liability = $request->checkLiability;

            if ($request->has('checkInformationAccurate'))
                $DMCARequest->check_information_accurate = $request->checkInformationAccurate;

            if ($request->has('checkAcknowledgeTermination'))
                $DMCARequest->check_acknowledge_termination = $request->checkAcknowledgeTermination;

            $templateData = $DMCARequest->attributesToArray();

            if (Auth::id())
                $DMCARequest->user_id = Auth::id();

            if ($DMCARequest->saveOrFail()) {
                $templateData['id'] = $DMCARequest->id;

                Mail::send('email.info.DMCARequest', ['data' => $templateData], function($message) {
                    $message->to(setting('site.contact_email'));
                    $message->subject('DMCA Request notification');
                });

                return back()
                    ->with('success', 'Your DMCA request has been successfully sent.');
            } else {
                return back()
                    ->with('error', 'Your DMCA request hasn\'t been sent. Please try again later.')
                    ->withInput();
            }
        }
    }
}
