<?php

namespace App\Http\Controllers;

use App\Services\AclService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class DashboardController extends Controller
{
    public function index(Request $request, AclService $acl): View
    {
        $user = $request->user();

        $dashboardActions = [
            1 => 'index',
            2 => 'index',
            3 => 'creator_home',
            4 => 'approver_home',
            5 => 'vacancy_officer_home',
            6 => 'vacancy_applier_home',
        ];

        $action = $dashboardActions[$user->group_id] ?? null;

        if (
            ! $action ||
            ! $acl->hasAccess($user, 'Dashboard', $action)
        ) {
            throw new AccessDeniedHttpException(
                'You are not authorized to access the dashboard.'
            );
        }

        $dashboardTitles = [
            'index' => 'Administration Dashboard',
            'creator_home' => 'Vacancy Creator Dashboard',
            'approver_home' => 'Vacancy Approver Dashboard',
            'vacancy_officer_home' => 'Officer Dashboard',
            'vacancy_applier_home' => 'Applicant Dashboard',
        ];

        return view('dashboard.index', [
            'dashboardAction' => $action,
            'dashboardTitle' => $dashboardTitles[$action],
            'user' => $user,
        ]);
    }
}
