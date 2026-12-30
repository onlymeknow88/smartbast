<?php

namespace App\Http\Controllers\API;

use Carbon\Carbon;
use App\Models\BaApp;
use App\Models\BaAppWf;
use App\Models\Project;
use App\Models\Currency;
use App\Models\ProjectPO;
use App\Models\Attachment;
use App\Models\BeritaAcara;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Helpers\ResponseFormatter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use App\Models\MasterMatrixApproval;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Storage;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class UpdateWfsController extends Controller
{
    public function updateWfs(Request $request)
    {
        // Extracting request parameters (dengan fallback casing)
        $Wfid = $request->WfId ?? $request->wf_id ?? $request->wfid ?? $request->WfID;
        $ApprovalId = $request->ApprovalId ?? $request->approval_id ?? $request->approvalid ?? $request->ApprovalID;
        $PublicKey = $request->PublicKey ?? $request->public_key ?? $request->publicKey;
        $ApproveAction = $request->ApproveAction ?? $request->approve_action ?? $request->action ?? $request->Action;
        $ActionDate = $request->ActionDate ?? $request->action_date ?? now()->format('Y-m-d H:i:s');
        $ApproveComment = $request->ApproveComment ?? $request->approve_comment ?? $request->comment ?? '';
        $NameApproval = $request->NameApproval ?? $request->name_approval ?? $request->name ?? '';

        // Define the valid public key
       $key = setting('public_key_approval');




        // Check for unauthorized access
        if ($PublicKey !== $key) {
            return ResponseFormatter::error('Unauthorized', 401);
        }

        // Find the approval application
        $baApps = BaApp::where('id', $ApprovalId)->first();
        if (!$baApps) {
            return ResponseFormatter::error('Approval not found', 404);
        }
        // Find the associated Berita Acara
       $beritaAcara = BeritaAcara::with([
            'worksheetBa' => function ($query) {
                $query->select(
                    'berita_acara_id',
                    'PONum',
                    'Invoice'
                );
            },
        ])->find($baApps->berita_acara_id);
        if (!$beritaAcara) {
            return ResponseFormatter::error('Berita Acara not found', 404);
        }

        // Find the associated project
        $project = Project::with('projectPos')->find($beritaAcara->project_id);
        if (!$project) {
            return ResponseFormatter::error('Project not found', 404);
        }

        // Find the workflow
        $baAppWfs = BaAppWf::find($Wfid);
        // $baAppWfs = BaAppWf::where('ba_app_id', $baApps->id)->where('Action', null)->orderBy('id', 'asc')->get();

        if (!$baAppWfs) {
            return ResponseFormatter::error('Workflow not found', 404);
        }


        // Handle approval actions
        switch ($ApproveAction) {
            case 'ONP':
                return $this->handleOnProgress($baApps, $baAppWfs, $ApproveAction, $ActionDate, $ApproveComment, $project, $beritaAcara);
            case 'APP':
            case 'REJ':
                return $this->handleApprovalOrRejection($baApps, $baAppWfs, $ApproveAction, $ActionDate, $ApproveComment, $project, $beritaAcara, $NameApproval);
            default:
                return ResponseFormatter::error('Invalid ApproveAction', 400);
        }
    }

    private function handleOnProgress($baApps, $baAppWfs, $ApproveAction, $ActionDate, $ApproveComment, $project, $beritaAcara)
    {
        // Validasi: pastikan semua level sebelumnya sudah APP sebelum level ini bisa diproses menjadi ONP
        $allWfs = BaAppWf::where('ba_app_id', $baApps->id)->orderBy('id', 'asc')->get();
        foreach ($allWfs as $wf) {
            if ($wf->id < $baAppWfs->id && $wf->Action !== 'APP') {
                Log::warning('handleOnProgress: previous level not yet approved, skipping ONP update', [
                    'ba_app_id'       => $baApps->id,
                    'current_wf_id'   => $baAppWfs->id,
                    'blocking_wf_id'  => $wf->id,
                    'blocking_level'  => $wf->ApprovalLevel,
                    'blocking_action' => $wf->Action,
                ]);
                return ResponseFormatter::error('Previous approval level not yet completed.', 422);
            }
        }

        $formattedDate = Carbon::parse($ActionDate)->format('Y-m-d H:i:s');

        //check approval list with value progress static
        $dbName = config('database.connections.mysql.database', env('DB_DATABASE', 'db_docapp'));
        $checkApprovalList = MasterMatrixApproval::getByProgressValue(100000)->first();
        $approvalList = DB::select("CALL `{$dbName}`.SP_GetApprovalByDeptLevel(?, ?)", [
            $project->DeptId,
            $checkApprovalList->Approval
        ]);

        // dd($approvalList);
        //update baAppWfs
        $dayLimitP1Notif = '';
        $dayLimitP2Notif = '';
        $dayLimitP3Notif = '';

        $CheckBaAppWfs = BaAppWf::where('ba_app_id', $baApps->id)->where('Action', null)->orderBy('id', 'asc')->get();
        $nextApproval = $CheckBaAppWfs->first();

         if (count($CheckBaAppWfs) == 2) {

            if ($baAppWfs->ApprovalLevel == 'Depthead' && $baAppWfs->ApprovalType == 'FIRST RESPONSE') {
                //divhead
                $dayLimitP1Notif = $approvalList[1]->EmailApproval;

                //divhead + depthead
                if (isset($approvalList[1]->EmailApproval)) {
                    $dayLimitP2Notif .= trim($approvalList[1]->EmailApproval) . '; ';
                }

                // depthead +divhead + director
                if (isset($approvalList[1]->EmailApproval)) {
                    $dayLimitP3Notif .= trim($approvalList[1]->EmailApproval) . '; ';
                }
            } elseif ($baAppWfs->ApprovalLevel == 'Divhead' && $baAppWfs->ApprovalType == 'FIRST RESPONSE') {
                //director
                if (isset($approvalList[2]->EmailApproval)) {
                    $dayLimitP1Notif = $approvalList[2]->EmailApproval;
                }

                //divhead + director
                if (isset($approvalList[1]->EmailApproval)) {
                    $dayLimitP2Notif .= trim($approvalList[1]->EmailApproval) . '; ';
                }
                if (isset($approvalList[2]->EmailApproval)) {
                    $dayLimitP2Notif .= trim($approvalList[2]->EmailApproval) . '; ';
                }

                // divhead + director + depthead
                if (isset($approvalList[1]->EmailApproval)) {
                    $dayLimitP3Notif .= trim($approvalList[1]->EmailApproval) . '; ';
                }
                if (isset($approvalList[2]->EmailApproval)) {
                    $dayLimitP3Notif .= trim($approvalList[2]->EmailApproval) . '; ';
                }
            } elseif ($baAppWfs->ApprovalLevel == 'Director' && $baAppWfs->ApprovalType == 'FIRST RESPONSE') {
                //director
                $dayLimitP1Notif = $approvalList[2]->EmailApproval;

                //divhead + director
                if (isset($approvalList[1]->EmailApproval)) {
                    $dayLimitP2Notif .= trim($approvalList[1]->EmailApproval) . '; ';
                }
                if (isset($approvalList[2]->EmailApproval)) {
                    $dayLimitP2Notif .= trim($approvalList[2]->EmailApproval) . '; ';
                }

                // divhead + director + depthead
                if (isset($approvalList[1]->EmailApproval)) {
                    $dayLimitP3Notif .= trim($approvalList[1]->EmailApproval) . '; ';
                }
                if (isset($approvalList[2]->EmailApproval)) {
                    $dayLimitP3Notif .= trim($approvalList[2]->EmailApproval) . '; ';
                }
            }
        } elseif (count($CheckBaAppWfs) == 3) {

            if ($baAppWfs->ApprovalLevel == 'Depthead' && $baAppWfs->ApprovalType == 'FIRST RESPONSE') {
                //divhead
                $dayLimitP1Notif = $approvalList[1]->EmailApproval;

                //divhead + depthead
                if (isset($approvalList[1]->EmailApproval)) {
                    $dayLimitP2Notif .= trim($approvalList[1]->EmailApproval) . '; ';
                }
                if (isset($approvalList[2]->EmailApproval)) {
                    $dayLimitP2Notif .= trim($approvalList[2]->EmailApproval) . '; ';
                }

                // depthead +divhead + director
                if (isset($approvalList[1]->EmailApproval)) {
                    $dayLimitP3Notif .= trim($approvalList[1]->EmailApproval) . '; ';
                }
                if (isset($approvalList[2]->EmailApproval)) {
                    $dayLimitP3Notif .= trim($approvalList[2]->EmailApproval) . '; ';
                }
            } elseif ($baAppWfs->ApprovalLevel == 'Divhead' && $baAppWfs->ApprovalType == 'FIRST RESPONSE') {
                //director
                if (isset($approvalList[2]->EmailApproval)) {
                    $dayLimitP1Notif = $approvalList[2]->EmailApproval;
                }

                //divhead + director
                if (isset($approvalList[1]->EmailApproval)) {
                    $dayLimitP2Notif .= trim($approvalList[1]->EmailApproval) . '; ';
                }
                if (isset($approvalList[2]->EmailApproval)) {
                    $dayLimitP2Notif .= trim($approvalList[2]->EmailApproval) . '; ';
                }

                // divhead + director + depthead
                if (isset($approvalList[1]->EmailApproval)) {
                    $dayLimitP3Notif .= trim($approvalList[1]->EmailApproval) . '; ';
                }
                if (isset($approvalList[2]->EmailApproval)) {
                    $dayLimitP3Notif .= trim($approvalList[2]->EmailApproval) . '; ';
                }
            } elseif ($baAppWfs->ApprovalLevel == 'Director' && $baAppWfs->ApprovalType == 'FIRST RESPONSE') {
                //director
                $dayLimitP1Notif = $approvalList[2]->EmailApproval;

                //divhead + director
                if (isset($approvalList[1]->EmailApproval)) {
                    $dayLimitP2Notif .= trim($approvalList[1]->EmailApproval) . '; ';
                }
                if (isset($approvalList[2]->EmailApproval)) {
                    $dayLimitP2Notif .= trim($approvalList[2]->EmailApproval) . '; ';
                }

                // divhead + director + depthead
                if (isset($approvalList[1]->EmailApproval)) {
                    $dayLimitP3Notif .= trim($approvalList[1]->EmailApproval) . '; ';
                }
                if (isset($approvalList[2]->EmailApproval)) {
                    $dayLimitP3Notif .= trim($approvalList[2]->EmailApproval) . '; ';
                }
            }
        } elseif (count($CheckBaAppWfs) == 4) {
            if ($baAppWfs) {
                if ($baAppWfs->ApprovalLevel == 'Checker' && $baAppWfs->ApprovalType == 'CHECK') {
                    //divhead
                    $dayLimitP1Notif = $approvalList[1]->EmailApproval;

                    //divhead + depthead
                    if (isset($approvalList[1]->EmailApproval)) {
                        $dayLimitP2Notif .= trim($approvalList[1]->EmailApproval) . '; ';
                    }
                    if (isset($approvalList[2]->EmailApproval)) {
                        $dayLimitP2Notif .= trim($approvalList[2]->EmailApproval) . '; ';
                    }

                    // depthead +divhead + director
                    if (isset($approvalList[1]->EmailApproval)) {
                        $dayLimitP3Notif .= trim($approvalList[1]->EmailApproval) . '; ';
                    }
                    if (isset($approvalList[2]->EmailApproval)) {
                        $dayLimitP3Notif .= trim($approvalList[2]->EmailApproval) . '; ';
                    }
                    if (isset($approvalList[3]->EmailApproval)) {
                        $dayLimitP3Notif .= trim($approvalList[3]->EmailApproval) . '; ';
                    }
                } elseif ($baAppWfs->ApprovalLevel == 'Depthead' && $baAppWfs->ApprovalType == 'FIRST RESPONSE') {
                    //divhead
                    $dayLimitP1Notif = $approvalList[2]->EmailApproval;

                    //divhead + depthead
                    if (isset($approvalList[2]->EmailApproval)) {
                        $dayLimitP2Notif .= trim($approvalList[2]->EmailApproval) . '; ';
                    }
                    if (isset($approvalList[3]->EmailApproval)) {
                        $dayLimitP2Notif .= trim($approvalList[3]->EmailApproval) . '; ';
                    }

                    // divhead + director
                    if (isset($approvalList[2]->EmailApproval)) {
                        $dayLimitP3Notif .= trim($approvalList[2]->EmailApproval) . '; ';
                    }
                    if (isset($approvalList[3]->EmailApproval)) {
                        $dayLimitP3Notif .= trim($approvalList[3]->EmailApproval) . '; ';
                    }
                } elseif ($baAppWfs->ApprovalLevel == 'Divhead' && $baAppWfs->ApprovalType == 'FIRST RESPONSE') {
                    //director
                    if (isset($approvalList[3]->EmailApproval)) {
                        $dayLimitP1Notif = $approvalList[3]->EmailApproval;
                    }

                    //director
                    if (isset($approvalList[3]->EmailApproval)) {
                        $dayLimitP2Notif .= trim($approvalList[3]->EmailApproval) . '; ';
                    }

                    // divhead + director + depthead
                    if (isset($approvalList[3]->EmailApproval)) {
                        $dayLimitP3Notif .= trim($approvalList[3]->EmailApproval) . '; ';
                    }
                } elseif ($baAppWfs->ApprovalLevel == 'Director' && $baAppWfs->ApprovalType == 'FIRST RESPONSE') {
                    //director
                    if (isset($approvalList[3]->EmailApproval)) {
                        $dayLimitP1Notif = $approvalList[3]->EmailApproval;
                    }

                    //divhead + director
                    if (isset($approvalList[2]->EmailApproval)) {
                        $dayLimitP2Notif .= trim($approvalList[2]->EmailApproval) . '; ';
                    }
                    if (isset($approvalList[3]->EmailApproval)) {
                        $dayLimitP2Notif .= trim($approvalList[3]->EmailApproval) . '; ';
                    }

                    // divhead + director + depthead
                    if (isset($approvalList[1]->EmailApproval)) {
                        $dayLimitP3Notif .= trim($approvalList[1]->EmailApproval) . '; ';
                    }
                    if (isset($approvalList[2]->EmailApproval)) {
                        $dayLimitP3Notif .= trim($approvalList[2]->EmailApproval) . '; ';
                    }
                    if (isset($approvalList[3]->EmailApproval)) {
                        $dayLimitP3Notif .= trim($approvalList[3]->EmailApproval) . '; ';
                    }
                }
            }
        } elseif (count($CheckBaAppWfs) == 5) {
            // SP returns 5 rows: [0]=Checker [1]=Depthead [2]=Checker [3]=Divhead [4]=Director
            if ($baAppWfs) {
                if ($baAppWfs->ApprovalLevel == 'Checker' && $baAppWfs->ApprovalType == 'CHECK') {
                    // next: depthead
                    if (isset($approvalList[1]->EmailApproval)) {
                        $dayLimitP1Notif = $approvalList[1]->EmailApproval;
                    }
                    if (isset($approvalList[1]->EmailApproval)) {
                        $dayLimitP2Notif .= trim($approvalList[1]->EmailApproval) . '; ';
                    }
                    if (isset($approvalList[3]->EmailApproval)) {
                        $dayLimitP2Notif .= trim($approvalList[3]->EmailApproval) . '; ';
                    }
                    if (isset($approvalList[1]->EmailApproval)) {
                        $dayLimitP3Notif .= trim($approvalList[1]->EmailApproval) . '; ';
                    }
                    if (isset($approvalList[3]->EmailApproval)) {
                        $dayLimitP3Notif .= trim($approvalList[3]->EmailApproval) . '; ';
                    }
                    if (isset($approvalList[4]->EmailApproval)) {
                        $dayLimitP3Notif .= trim($approvalList[4]->EmailApproval) . '; ';
                    }
                } elseif ($baAppWfs->ApprovalLevel == 'Depthead' && $baAppWfs->ApprovalType == 'FIRST RESPONSE') {
                    // next: divhead [3]
                    if (isset($approvalList[3]->EmailApproval)) {
                        $dayLimitP1Notif = $approvalList[3]->EmailApproval;
                    }
                    if (isset($approvalList[3]->EmailApproval)) {
                        $dayLimitP2Notif .= trim($approvalList[3]->EmailApproval) . '; ';
                    }
                    if (isset($approvalList[4]->EmailApproval)) {
                        $dayLimitP2Notif .= trim($approvalList[4]->EmailApproval) . '; ';
                    }
                    if (isset($approvalList[3]->EmailApproval)) {
                        $dayLimitP3Notif .= trim($approvalList[3]->EmailApproval) . '; ';
                    }
                    if (isset($approvalList[4]->EmailApproval)) {
                        $dayLimitP3Notif .= trim($approvalList[4]->EmailApproval) . '; ';
                    }
                } elseif ($baAppWfs->ApprovalLevel == 'Divhead' && $baAppWfs->ApprovalType == 'FIRST RESPONSE') {
                    // next: director [4]
                    if (isset($approvalList[4]->EmailApproval)) {
                        $dayLimitP1Notif = $approvalList[4]->EmailApproval;
                    }
                    if (isset($approvalList[4]->EmailApproval)) {
                        $dayLimitP2Notif .= trim($approvalList[4]->EmailApproval) . '; ';
                    }
                    if (isset($approvalList[4]->EmailApproval)) {
                        $dayLimitP3Notif .= trim($approvalList[4]->EmailApproval) . '; ';
                    }
                } elseif ($baAppWfs->ApprovalLevel == 'Director' && $baAppWfs->ApprovalType == 'FIRST RESPONSE') {
                    // final approver
                    if (isset($approvalList[4]->EmailApproval)) {
                        $dayLimitP1Notif = $approvalList[4]->EmailApproval;
                    }
                    if (isset($approvalList[3]->EmailApproval)) {
                        $dayLimitP2Notif .= trim($approvalList[3]->EmailApproval) . '; ';
                    }
                    if (isset($approvalList[4]->EmailApproval)) {
                        $dayLimitP2Notif .= trim($approvalList[4]->EmailApproval) . '; ';
                    }
                    if (isset($approvalList[1]->EmailApproval)) {
                        $dayLimitP3Notif .= trim($approvalList[1]->EmailApproval) . '; ';
                    }
                    if (isset($approvalList[3]->EmailApproval)) {
                        $dayLimitP3Notif .= trim($approvalList[3]->EmailApproval) . '; ';
                    }
                    if (isset($approvalList[4]->EmailApproval)) {
                        $dayLimitP3Notif .= trim($approvalList[4]->EmailApproval) . '; ';
                    }
                }
            }
        }

       if ($baAppWfs->ApprovalLevel == 'Checker' && $baAppWfs->ApprovalType == 'CHECK') {
            //update status and date send
            $baAppWfs->update([
                'Action' => $ApproveAction,
                'DateSend' => $formattedDate,
                'DayLimit' => 3,
            ]);
        } elseif ($baAppWfs->ApprovalLevel == 'Depthead' && $baAppWfs->ApprovalType == 'FIRST RESPONSE') {
            //update status and date send
            $baAppWfs->update([
                'Action' => $ApproveAction,
                'DateSend' => $formattedDate,
                'DayLimit' => 3,
                'DayLimitP1Notif' => $dayLimitP1Notif,
                'DayLimitP2Notif' => $dayLimitP2Notif,
                'DayLimitP3Notif' => $dayLimitP3Notif
            ]);
        } elseif ($baAppWfs->ApprovalLevel == 'Divhead' && $baAppWfs->ApprovalType == 'FIRST RESPONSE') {
            //update status and date send
            $baAppWfs->update([
                'Action' => $ApproveAction,
                'DateSend' => $formattedDate,
                'DayLimit' => 3,
                'DayLimitP1Notif' => $dayLimitP1Notif,
                'DayLimitP2Notif' => $dayLimitP2Notif,
                'DayLimitP3Notif' => $dayLimitP3Notif
            ]);
        } elseif ($baAppWfs->ApprovalLevel == 'Director' && $baAppWfs->ApprovalType == 'FIRST RESPONSE') {
            //update status and date send
            $baAppWfs->update([
                'Action' => $ApproveAction,
                'DateSend' => $formattedDate,
                'DayLimit' => 3,
                'DayLimitP1Notif' => $dayLimitP1Notif,
                'DayLimitP2Notif' => $dayLimitP2Notif,
                'DayLimitP3Notif' => $dayLimitP3Notif
            ]);
        }

        $baApps->update(['ApprovalStatus' => 'OnProgress']);

        return ResponseFormatter::success(null, 'Approval request sent successfully');
    }


    private function handleApprovalOrRejection($baApps, $baAppWfs, $ApproveAction, $ActionDate, $ApproveComment, $project, $beritaAcara, $NameApproval)
    {
        if ($ApproveAction === 'REJ') {
            return $this->updateApprovalStatusReject($baApps, $baAppWfs, $ActionDate, $ApproveAction, $ApproveComment, $project, $beritaAcara, $NameApproval);
        } else {
            return $this->updateApprovalStatusApproved($baApps, $baAppWfs, $ActionDate, $ApproveAction, $ApproveComment, $project, $beritaAcara, $NameApproval);
        }
    }

    private function updateApprovalStatusReject($baApps, $baAppWfs, $ActionDate, $ApproveAction, $ApproveComment, $project, $beritaAcara, $NameApproval)
    {
        $formattedDate = Carbon::parse($ActionDate)->format('Y-m-d H:i:s');

        $curs = Currency::where('CursExchange', $project->Currency)->first();
        $progressValue = ($curs && $curs->Value > 0)
            ? $beritaAcara->ProgressValue / $curs->Value
            : $beritaAcara->ProgressValue;

        $checkApprovalList = MasterMatrixApproval::getByProgressValue($progressValue, $project->ProjectName)->first()
            ?: MasterMatrixApproval::getByProgressValue(100000)->first();

        //check approval list with value progress static
        $dbName = config('database.connections.mysql.database', env('DB_DATABASE', 'db_docapp'));
        $approvalList = DB::select("CALL `{$dbName}`.SP_GetApprovalByDeptLevel(?, ?)", [
            $project->DeptId,
            $checkApprovalList->Approval
        ]);

        if (count($approvalList) == 2 && $approvalList[0]->AppLevel == 'Checker') {
            if ($checkApprovalList->Approval == 'DeptHead') {
                if ($baAppWfs->ApprovalLevel == 'Checker' && $baAppWfs->ApprovalType == 'CHECK') {
                    //update status and date send
                    $baAppWfs->update([
                        'Action' => $ApproveAction,
                        'ActionDate' => $formattedDate,
                        'Comment' => $ApproveComment,
                        'ApproverName' => $NameApproval
                    ]);
                } elseif ($baAppWfs->ApprovalLevel == 'Depthead' && $baAppWfs->ApprovalType == 'FIRST RESPONSE') {
                    //update status and date send
                    $baAppWfs->update([
                        'Action' => $ApproveAction,
                        'ActionDate' => $formattedDate,
                        'Comment' => $ApproveComment,
                        'ApproverName' => $NameApproval
                    ]);
                } elseif ($baAppWfs->ApprovalLevel == 'Divhead' && $baAppWfs->ApprovalType == 'FIRST RESPONSE') {
                    //update status and date send
                    $baAppWfs->update([
                        'Action' => $ApproveAction,
                        'ActionDate' => $formattedDate,
                        'Comment' => $ApproveComment,
                        'ApproverName' => $NameApproval
                    ]);
                }
            } elseif ($checkApprovalList->Approval == 'DeptHead,DivHead') {
                if ($baAppWfs->ApprovalLevel == 'Checker' && $baAppWfs->ApprovalType == 'CHECK') {
                    //update status and date send
                    $baAppWfs->update([
                        'Action' => $ApproveAction,
                        'ActionDate' => $formattedDate,
                        'Comment' => $ApproveComment,
                        'ApproverName' => $NameApproval
                    ]);
                } elseif ($baAppWfs->ApprovalLevel == 'Depthead' && $baAppWfs->ApprovalType == 'FIRST RESPONSE') {
                    //update status and date send
                    $baAppWfs->update([
                        'Action' => $ApproveAction,
                        'ActionDate' => $formattedDate,
                        'Comment' => $ApproveComment,
                        'ApproverName' => $NameApproval
                    ]);
                } elseif ($baAppWfs->ApprovalLevel == 'Divhead' && $baAppWfs->ApprovalType == 'FIRST RESPONSE') {
                    //update status and date send
                    $baAppWfs->update([
                        'Action' => $ApproveAction,
                        'ActionDate' => $formattedDate,
                        'Comment' => $ApproveComment,
                        'ApproverName' => $NameApproval
                    ]);
                }
            }
        } elseif (count($approvalList) == 3 && $approvalList[0]->AppLevel == 'Checker') {
            if ($checkApprovalList->Approval == 'DeptHead') {
                if ($baAppWfs->ApprovalLevel == 'Checker' && $baAppWfs->ApprovalType == 'CHECK') {
                    //update status and date send
                    $baAppWfs->update([
                        'Action' => $ApproveAction,
                        'ActionDate' => $formattedDate,
                        'Comment' => $ApproveComment,
                        'ApproverName' => $NameApproval
                    ]);
                } elseif ($baAppWfs->ApprovalLevel == 'Divhead' && $baAppWfs->ApprovalType == 'FIRST RESPONSE') {
                    //update status and date send
                    $baAppWfs->update([
                        'Action' => $ApproveAction,
                        'ActionDate' => $formattedDate,
                        'Comment' => $ApproveComment,
                        'ApproverName' => $NameApproval
                    ]);
                }
            } elseif ($checkApprovalList->Approval == 'DeptHead,DivHead') {
                if ($baAppWfs->ApprovalLevel == 'Checker' && $baAppWfs->ApprovalType == 'CHECK') {
                    //update status and date send
                    $baAppWfs->update([
                        'Action' => $ApproveAction,
                        'ActionDate' => $formattedDate,
                        'Comment' => $ApproveComment,
                        'ApproverName' => $NameApproval
                    ]);
                } elseif ($baAppWfs->ApprovalLevel == 'Divhead' && $baAppWfs->ApprovalType == 'FIRST RESPONSE') {
                    //update status and date send
                    $baAppWfs->update([
                        'Action' => $ApproveAction,
                        'ActionDate' => $formattedDate,
                        'Comment' => $ApproveComment,
                        'ApproverName' => $NameApproval
                    ]);
                }
            } elseif ($checkApprovalList->Approval == 'DeptHead,DivHead,Director') {
                if ($baAppWfs->ApprovalLevel == 'Checker' && $baAppWfs->ApprovalType == 'CHECK') {
                    //update status and date send
                    $baAppWfs->update([
                        'Action' => $ApproveAction,
                        'ActionDate' => $formattedDate,
                        'Comment' => $ApproveComment,
                        'ApproverName' => $NameApproval
                    ]);
                } elseif ($baAppWfs->ApprovalLevel == 'Divhead' && $baAppWfs->ApprovalType == 'FIRST RESPONSE') {
                    //update status and date send
                    $baAppWfs->update([
                        'Action' => $ApproveAction,
                        'ActionDate' => $formattedDate,
                        'Comment' => $ApproveComment,
                        'ApproverName' => $NameApproval
                    ]);
                } elseif ($baAppWfs->ApprovalLevel == 'Director' && $baAppWfs->ApprovalType == 'FIRST RESPONSE') {
                    //update status and date send
                    $baAppWfs->update([
                        'Action' => $ApproveAction,
                        'ActionDate' => $formattedDate,
                        'Comment' => $ApproveComment,
                        'ApproverName' => $NameApproval
                    ]);
                }
            }
        } elseif (count($approvalList) == 4 && $approvalList[0]->AppLevel == 'Checker') {
            if ($checkApprovalList->Approval == 'DeptHead') {
                if ($baAppWfs->ApprovalLevel == 'Checker' && $baAppWfs->ApprovalType == 'CHECK') {
                    //update status and date send
                    $baAppWfs->update([
                        'Action' => $ApproveAction,
                        'ActionDate' => $formattedDate,
                        'Comment' => $ApproveComment,
                        'ApproverName' => $NameApproval
                    ]);
                } elseif ($baAppWfs->ApprovalLevel == 'Depthead' && $baAppWfs->ApprovalType == 'FIRST RESPONSE') {
                    //update status and date send
                    $baAppWfs->update([
                        'Action' => $ApproveAction,
                        'ActionDate' => $formattedDate,
                        'Comment' => $ApproveComment,
                        'ApproverName' => $NameApproval
                    ]);
                }
            } elseif ($checkApprovalList->Approval == 'DeptHead,DivHead') {
                if ($baAppWfs->ApprovalLevel == 'Checker' && $baAppWfs->ApprovalType == 'CHECK') {
                    //update status and date send
                    $baAppWfs->update([
                        'Action' => $ApproveAction,
                        'ActionDate' => $formattedDate,
                        'Comment' => $ApproveComment,
                        'ApproverName' => $NameApproval
                    ]);
                } elseif ($baAppWfs->ApprovalLevel == 'Depthead' && $baAppWfs->ApprovalType == 'FIRST RESPONSE') {
                    //update status and date send
                    $baAppWfs->update([
                        'Action' => $ApproveAction,
                        'ActionDate' => $formattedDate,
                        'Comment' => $ApproveComment,
                        'ApproverName' => $NameApproval
                    ]);
                } elseif ($baAppWfs->ApprovalLevel == 'Divhead' && $baAppWfs->ApprovalType == 'FIRST RESPONSE') {
                    //update status and date send
                    $baAppWfs->update([
                        'Action' => $ApproveAction,
                        'ActionDate' => $formattedDate,
                        'Comment' => $ApproveComment,
                        'ApproverName' => $NameApproval
                    ]);
                }
            } elseif ($checkApprovalList->Approval == 'DeptHead,DivHead,Director') {
                if ($baAppWfs->ApprovalLevel == 'Checker' && $baAppWfs->ApprovalType == 'CHECK') {
                    //update status and date send
                    $baAppWfs->update([
                        'Action' => $ApproveAction,
                        'ActionDate' => $formattedDate,
                        'Comment' => $ApproveComment,
                        'ApproverName' => $NameApproval
                    ]);
                } elseif ($baAppWfs->ApprovalLevel == 'Depthead' && $baAppWfs->ApprovalType == 'FIRST RESPONSE') {
                    //update status and date send
                    $baAppWfs->update([
                        'Action' => $ApproveAction,
                        'ActionDate' => $formattedDate,
                        'Comment' => $ApproveComment,
                        'ApproverName' => $NameApproval
                    ]);
                } elseif ($baAppWfs->ApprovalLevel == 'Divhead' && $baAppWfs->ApprovalType == 'FIRST RESPONSE') {
                    //update status and date send
                    $baAppWfs->update([
                        'Action' => $ApproveAction,
                        'ActionDate' => $formattedDate,
                        'Comment' => $ApproveComment,
                        'ApproverName' => $NameApproval
                    ]);
                } elseif ($baAppWfs->ApprovalLevel == 'Director' && $baAppWfs->ApprovalType == 'FIRST RESPONSE') {
                    //update status and date send
                    $baAppWfs->update([
                        'Action' => $ApproveAction,
                        'ActionDate' => $formattedDate,
                        'Comment' => $ApproveComment,
                        'ApproverName' => $NameApproval
                    ]);
                }
            }
        } elseif (count($approvalList) == 5 && $approvalList[0]->AppLevel == 'Checker') {
            // SP returns 5 rows: [0]=Checker [1]=Depthead [2]=Checker [3]=Divhead [4]=Director
            if ($checkApprovalList->Approval == 'DeptHead,DivHead,Director') {
                if ($baAppWfs->ApprovalLevel == 'Checker' && $baAppWfs->ApprovalType == 'CHECK') {
                    $baAppWfs->update([
                        'Action' => $ApproveAction,
                        'ActionDate' => $formattedDate,
                        'Comment' => $ApproveComment,
                        'ApproverName' => $NameApproval
                    ]);
                } elseif ($baAppWfs->ApprovalLevel == 'Depthead' && $baAppWfs->ApprovalType == 'FIRST RESPONSE') {
                    $baAppWfs->update([
                        'Action' => $ApproveAction,
                        'ActionDate' => $formattedDate,
                        'Comment' => $ApproveComment,
                        'ApproverName' => $NameApproval
                    ]);
                } elseif ($baAppWfs->ApprovalLevel == 'Divhead' && $baAppWfs->ApprovalType == 'FIRST RESPONSE') {
                    $baAppWfs->update([
                        'Action' => $ApproveAction,
                        'ActionDate' => $formattedDate,
                        'Comment' => $ApproveComment,
                        'ApproverName' => $NameApproval
                    ]);
                } elseif ($baAppWfs->ApprovalLevel == 'Director' && $baAppWfs->ApprovalType == 'FIRST RESPONSE') {
                    $baAppWfs->update([
                        'Action' => $ApproveAction,
                        'ActionDate' => $formattedDate,
                        'Comment' => $ApproveComment,
                        'ApproverName' => $NameApproval
                    ]);
                }
            }
        }
        // dd($baAppWfs);
        // Update the workflow status
        // if ($baAppWfs->ApprovalLevel == 'Checker' && $baAppWfs->ApprovalType == 'CHECK') {
        //     //update status and date send
        //     $baAppWfs->update([
        //         'Action' => $ApproveAction,
        //         'ActionDate' => $formattedDate
        //     ]);

        //     // $CheckBaAppWfs = BaAppWf::where('ba_app_id', $baApps->id)->where('Action', null)->orderBy('id', 'asc')->get();
        //     // $nextApproval = $CheckBaAppWfs->first();

        //     // $this->processNextApproval($nextApproval, $project, $beritaAcara, $baAppWfs);
        // } elseif ($baAppWfs->ApprovalLevel == 'Depthead' && $baAppWfs->ApprovalType == 'FIRST RESPONSE') {
        //     //update status and date send
        //     $baAppWfs->update([
        //         'Action' => $ApproveAction,
        //         'ActionDate' => $formattedDate
        //     ]);
        //     // $CheckBaAppWfs = BaAppWf::where('ba_app_id', $baApps->id)->where('Action', null)->orderBy('id', 'asc')->get();
        //     // $nextApproval = $CheckBaAppWfs->first();

        //     // $this->processNextApproval($nextApproval, $project, $beritaAcara, $baAppWfs);
        // } elseif ($baAppWfs->ApprovalLevel == 'Divhead' && $baAppWfs->ApprovalType == 'FIRST RESPONSE') {
        //     //update status and date send
        //     $baAppWfs->update([
        //         'Action' => $ApproveAction,
        //         'ActionDate' => $formattedDate
        //     ]);
        //     // $CheckBaAppWfs = BaAppWf::where('ba_app_id', $baApps->id)->where('Action', null)->orderBy('id', 'asc')->get();
        //     // $nextApproval = $CheckBaAppWfs->first();

        //     // $this->processNextApproval($nextApproval, $project, $beritaAcara, $baAppWfs);
        // } elseif ($baAppWfs->ApprovalLevel == 'Director' && $baAppWfs->ApprovalType == 'FIRST RESPONSE') {
        //     //update status and date send
        //     $baAppWfs->update([
        //         'Action' => $ApproveAction,
        //         'ActionDate' => $formattedDate
        //     ]);
        //     // $CheckBaAppWfs = BaAppWf::where('ba_app_id', $baApps->id)->where('Action', null)->orderBy('id', 'asc')->get();
        //     // $nextApproval = $CheckBaAppWfs->first();

        //     // $this->finalApprovalCallback($project, $beritaAcara, $baApps, $baAppWfs);
        // }

        $baApps->update(['ApprovalStatus' => 'Reject']);
        $beritaAcara->update([
            'DocStatus' => 'NotCompleted'
        ]);
    }


    private function updateApprovalStatusApproved($baApps, $baAppWfs, $ActionDate, $ApproveAction, $ApproveComment, $project, $beritaAcara, $NameApproval)
    {
        $formattedDate = Carbon::parse($ActionDate)->format('Y-m-d H:i:s');

        $curs = Currency::where('CursExchange', $project->Currency)->first();
        $progressValue = ($curs && $curs->Value > 0)
            ? $beritaAcara->ProgressValue / $curs->Value
            : $beritaAcara->ProgressValue;

        $checkApprovalList = MasterMatrixApproval::getByProgressValue($progressValue, $project->ProjectName)->first()
            ?: MasterMatrixApproval::getByProgressValue(100000)->first();

        // Validasi: pastikan semua level sebelumnya sudah APP sebelum level ini bisa diproses
        // Ambil semua wfs untuk ba_app ini, urutkan by id
        $allWfs = BaAppWf::where('ba_app_id', $baApps->id)->orderBy('id', 'asc')->get();
        foreach ($allWfs as $wf) {
            // Jika ada level sebelum $baAppWfs yang belum APP, return error
            if ($wf->id < $baAppWfs->id && $wf->Action !== 'APP') {
                Log::warning('updateApprovalStatusApproved: previous level not yet approved, skipping', [
                    'ba_app_id'       => $baApps->id,
                    'current_wf_id'   => $baAppWfs->id,
                    'blocking_wf_id'  => $wf->id,
                    'blocking_level'  => $wf->ApprovalLevel,
                    'blocking_action' => $wf->Action,
                ]);
                return ResponseFormatter::error('Previous approval level not yet completed.', 422);
            }
        }

        //check approval list with value progress static
        $dbName = config('database.connections.mysql.database', env('DB_DATABASE', 'db_docapp'));
        $approvalList = DB::select("CALL `{$dbName}`.SP_GetApprovalByDeptLevel(?, ?)", [
            $project->DeptId,
            $checkApprovalList->Approval
        ]);

         if (count($approvalList) == 2 && $approvalList[0]->AppLevel == 'Checker') {
            //done cek no divhead, director IT3, IT2
            if ($checkApprovalList->Approval == 'DeptHead') {
                if ($baAppWfs->ApprovalLevel == 'Checker' && $baAppWfs->ApprovalType == 'CHECK') {
                    //update status and date send
                    $baAppWfs->update([
                        'Action' => $ApproveAction,
                        'ActionDate' => $formattedDate,
                        'Comment' => $ApproveComment,
                        'ApproverName' => $NameApproval
                    ]);

                    $CheckBaAppWfs = BaAppWf::where('ba_app_id', $baApps->id)->where('Action', null)->orderBy('id', 'asc')->get();
                    $nextApproval = $CheckBaAppWfs->first();

                    $this->processNextApproval($nextApproval, $project, $beritaAcara, $baAppWfs);
                }
                // done cek IT3
                elseif ($baAppWfs->ApprovalLevel == 'Depthead' && $baAppWfs->ApprovalType == 'FIRST RESPONSE') {
                    //update status and date send
                    $baAppWfs->update([
                        'Action' => $ApproveAction,
                        'ActionDate' => $formattedDate,
                        'Comment' => $ApproveComment,
                        'ApproverName' => $NameApproval
                    ]);
                    $baApps->update([
                        'ApprovalStatus' => 'Approved'
                    ]);

                    $beritaAcara->update([
                        'DocStatus' => 'Completed'
                    ]);
                    $this->uploadFile($beritaAcara);

                    return ResponseFormatter::success($baApps, 'Final approval status updated.');
                }
                // done cek IT2
                elseif ($baAppWfs->ApprovalLevel == 'Divhead' && $baAppWfs->ApprovalType == 'FIRST RESPONSE') {
                    //update status and date send
                    $baAppWfs->update([
                        'Action' => $ApproveAction,
                        'ActionDate' => $formattedDate,
                        'Comment' => $ApproveComment,
                        'ApproverName' => $NameApproval
                    ]);
                    $baApps->update([
                        'ApprovalStatus' => 'Approved'
                    ]);
                    $beritaAcara->update([
                        'DocStatus' => 'Completed'
                    ]);
                    $this->uploadFile($beritaAcara);
                    return ResponseFormatter::success($baApps, 'Final approval status updated.');
                }
            } elseif ($checkApprovalList->Approval == 'DeptHead,DivHead') {
                if ($baAppWfs->ApprovalLevel == 'Checker' && $baAppWfs->ApprovalType == 'CHECK') {
                    //update status and date send
                    $baAppWfs->update([
                        'Action' => $ApproveAction,
                        'ActionDate' => $formattedDate,
                        'Comment' => $ApproveComment,
                        'ApproverName' => $NameApproval
                    ]);

                    $CheckBaAppWfs = BaAppWf::where('ba_app_id', $baApps->id)->where('Action', null)->orderBy('id', 'asc')->get();
                    $nextApproval = $CheckBaAppWfs->first();

                    $this->processNextApproval($nextApproval, $project, $beritaAcara, $baAppWfs);
                } elseif ($baAppWfs->ApprovalLevel == 'Depthead' && $baAppWfs->ApprovalType == 'FIRST RESPONSE') {
                    //update status and date send
                    $baAppWfs->update([
                        'Action' => $ApproveAction,
                        'ActionDate' => $formattedDate,
                        'Comment' => $ApproveComment,
                        'ApproverName' => $NameApproval
                    ]);
                    $baApps->update([
                        'ApprovalStatus' => 'Approved'
                    ]);
                    $beritaAcara->update([
                        'DocStatus' => 'Completed'
                    ]);
                    $this->uploadFile($beritaAcara);
                    return ResponseFormatter::success($baApps, 'Final approval status updated.');
                }
                // done cek IT2
                elseif ($baAppWfs->ApprovalLevel == 'Divhead' && $baAppWfs->ApprovalType == 'FIRST RESPONSE') {
                    //update status and date send
                    $baAppWfs->update([
                        'Action' => $ApproveAction,
                        'ActionDate' => $formattedDate,
                        'Comment' => $ApproveComment,
                        'ApproverName' => $NameApproval
                    ]);
                    $beritaAcara->update([
                        'DocStatus' => 'Completed'
                    ]);
                    $baApps->update([
                        'ApprovalStatus' => 'Approved'
                    ]);
                    $this->uploadFile($beritaAcara);
                    return ResponseFormatter::success($baApps, 'Final approval status updated.');
                }
            }
        } elseif (count($approvalList) == 3 && $approvalList[0]->AppLevel == 'Checker') {

            if ($checkApprovalList->Approval == 'DeptHead') {
                if ($baAppWfs->ApprovalLevel == 'Checker' && $baAppWfs->ApprovalType == 'CHECK') {
                    //update status and date send
                    $baAppWfs->update([
                        'Action' => $ApproveAction,
                        'ActionDate' => $formattedDate,
                        'Comment' => $ApproveComment,
                        'ApproverName' => $NameApproval
                    ]);

                    $CheckBaAppWfs = BaAppWf::where('ba_app_id', $baApps->id)->where('Action', null)->orderBy('id', 'asc')->get();
                    $nextApproval = $CheckBaAppWfs->first();

                    $this->processNextApproval($nextApproval, $project, $beritaAcara, $baAppWfs);
                } elseif ($baAppWfs->ApprovalLevel == 'Divhead' && $baAppWfs->ApprovalType == 'FIRST RESPONSE') {
                    //update status and date send
                    $baAppWfs->update([
                        'Action' => $ApproveAction,
                        'ActionDate' => $formattedDate,
                        'Comment' => $ApproveComment,
                        'ApproverName' => $NameApproval
                    ]);
                    $beritaAcara->update([
                        'DocStatus' => 'Completed'
                    ]);
                    $baApps->update([
                        'ApprovalStatus' => 'Approved'
                    ]);
                    $this->uploadFile($beritaAcara);
                    return ResponseFormatter::success($baApps, 'Final approval status updated.');
                }
            }
            //done cek no director IT3
            elseif ($checkApprovalList->Approval == 'DeptHead,DivHead') {
                if ($baAppWfs->ApprovalLevel == 'Checker' && $baAppWfs->ApprovalType == 'CHECK') {
                    //update status and date send
                    $baAppWfs->update([
                        'Action' => $ApproveAction,
                        'ActionDate' => $formattedDate,
                        'Comment' => $ApproveComment,
                        'ApproverName' => $NameApproval
                    ]);

                    $CheckBaAppWfs = BaAppWf::where('ba_app_id', $baApps->id)->where('Action', null)->orderBy('id', 'asc')->get();
                    $nextApproval = $CheckBaAppWfs->first();

                    $this->processNextApproval($nextApproval, $project, $beritaAcara, $baAppWfs);
                } elseif ($baAppWfs->ApprovalLevel == 'Depthead' && $baAppWfs->ApprovalType == 'FIRST RESPONSE') {
                    //update status and date send
                    $baAppWfs->update([
                        'Action' => $ApproveAction,
                        'ActionDate' => $formattedDate,
                        'Comment' => $ApproveComment,
                        'ApproverName' => $NameApproval
                    ]);
                    $CheckBaAppWfs = BaAppWf::where('ba_app_id', $baApps->id)->where('Action', null)->orderBy('id', 'asc')->get();
                    $nextApproval = $CheckBaAppWfs->first();

                    $this->processNextApproval($nextApproval, $project, $beritaAcara, $baAppWfs);
                } elseif ($baAppWfs->ApprovalLevel == 'Divhead' && $baAppWfs->ApprovalType == 'FIRST RESPONSE') {
                    //update status and date send
                    $baAppWfs->update([
                        'Action' => $ApproveAction,
                        'ActionDate' => $formattedDate,
                        'Comment' => $ApproveComment,
                        'ApproverName' => $NameApproval
                    ]);
                    $beritaAcara->update([
                        'DocStatus' => 'Completed'
                    ]);
                    $baApps->update([
                        'ApprovalStatus' => 'Approved'
                    ]);
                    $this->uploadFile($beritaAcara);
                    return ResponseFormatter::success($baApps, 'Final approval status updated.');
                }
            }
            //done cek no depthead, IT2
            elseif ($checkApprovalList->Approval == 'DeptHead,DivHead,Director') {
                if ($baAppWfs->ApprovalLevel == 'Checker' && $baAppWfs->ApprovalType == 'CHECK') {
                    //update status and date send
                    $baAppWfs->update([
                        'Action' => $ApproveAction,
                        'ActionDate' => $formattedDate,
                        'Comment' => $ApproveComment,
                        'ApproverName' => $NameApproval
                    ]);

                    $CheckBaAppWfs = BaAppWf::where('ba_app_id', $baApps->id)->where('Action', null)->orderBy('id', 'asc')->get();
                    $nextApproval = $CheckBaAppWfs->first();

                    $this->processNextApproval($nextApproval, $project, $beritaAcara, $baAppWfs);
                } elseif ($baAppWfs->ApprovalLevel == 'Divhead' && $baAppWfs->ApprovalType == 'FIRST RESPONSE') {
                    //update status and date send
                    $baAppWfs->update([
                        'Action' => $ApproveAction,
                        'ActionDate' => $formattedDate,
                        'Comment' => $ApproveComment,
                        'ApproverName' => $NameApproval
                    ]);
                    $CheckBaAppWfs = BaAppWf::where('ba_app_id', $baApps->id)->where('Action', null)->orderBy('id', 'asc')->get();
                    $nextApproval = $CheckBaAppWfs->first();

                    $this->processNextApproval($nextApproval, $project, $beritaAcara, $baAppWfs);
                } elseif ($baAppWfs->ApprovalLevel == 'Director' && $baAppWfs->ApprovalType == 'FIRST RESPONSE') {
                    //update status and date send
                    $baAppWfs->update([
                        'Action' => $ApproveAction,
                        'ActionDate' => $formattedDate,
                        'Comment' => $ApproveComment,
                        'ApproverName' => $NameApproval
                    ]);

                    $beritaAcara->update([
                        'DocStatus' => 'Completed'
                    ]);

                    $baApps->update([
                        'ApprovalStatus' => 'Approved'
                    ]);
                    $this->uploadFile($beritaAcara);
                    return ResponseFormatter::success($baApps, 'Final approval status updated.');
                }
            }
        } elseif (count($approvalList) == 4 && $approvalList[0]->AppLevel == 'Checker') {
            if ($checkApprovalList->Approval == 'DeptHead') {
                if ($baAppWfs->ApprovalLevel == 'Checker' && $baAppWfs->ApprovalType == 'CHECK') {
                    //update status and date send
                    $baAppWfs->update([
                        'Action' => $ApproveAction,
                        'ActionDate' => $formattedDate,
                        'Comment' => $ApproveComment,
                        'ApproverName' => $NameApproval
                    ]);

                    $CheckBaAppWfs = BaAppWf::where('ba_app_id', $baApps->id)->where('Action', null)->orderBy('id', 'asc')->get();
                    $nextApproval = $CheckBaAppWfs->first();

                    $this->processNextApproval($nextApproval, $project, $beritaAcara, $baAppWfs);
                } elseif ($baAppWfs->ApprovalLevel == 'Depthead' && $baAppWfs->ApprovalType == 'FIRST RESPONSE') {
                    //update status and date send
                    $baAppWfs->update([
                        'Action' => $ApproveAction,
                        'ActionDate' => $formattedDate,
                        'Comment' => $ApproveComment,
                        'ApproverName' => $NameApproval
                    ]);
                    $beritaAcara->update([
                        'DocStatus' => 'Completed'
                    ]);
                    $baApps->update([
                        'ApprovalStatus' => 'Approved'
                    ]);
                    $this->uploadFile($beritaAcara);
                    return ResponseFormatter::success($baApps, 'Final approval status updated.');
                }
            } elseif ($checkApprovalList->Approval == 'DeptHead,DivHead') {
                if ($baAppWfs->ApprovalLevel == 'Checker' && $baAppWfs->ApprovalType == 'CHECK') {
                    //update status and date send
                    $baAppWfs->update([
                        'Action' => $ApproveAction,
                        'ActionDate' => $formattedDate,
                        'Comment' => $ApproveComment,
                        'ApproverName' => $NameApproval
                    ]);

                    $CheckBaAppWfs = BaAppWf::where('ba_app_id', $baApps->id)->where('Action', null)->orderBy('id', 'asc')->get();
                    $nextApproval = $CheckBaAppWfs->first();

                    $this->processNextApproval($nextApproval, $project, $beritaAcara, $baAppWfs);
                } elseif ($baAppWfs->ApprovalLevel == 'Depthead' && $baAppWfs->ApprovalType == 'FIRST RESPONSE') {
                    //update status and date send
                    $baAppWfs->update([
                        'Action' => $ApproveAction,
                        'ActionDate' => $formattedDate,
                        'Comment' => $ApproveComment,
                        'ApproverName' => $NameApproval
                    ]);
                    $CheckBaAppWfs = BaAppWf::where('ba_app_id', $baApps->id)->where('Action', null)->orderBy('id', 'asc')->get();
                    $nextApproval = $CheckBaAppWfs->first();

                    $this->processNextApproval($nextApproval, $project, $beritaAcara, $baAppWfs);
                } elseif ($baAppWfs->ApprovalLevel == 'Divhead' && $baAppWfs->ApprovalType == 'FIRST RESPONSE') {
                    //update status and date send
                    $baAppWfs->update([
                        'Action' => $ApproveAction,
                        'ActionDate' => $formattedDate,
                        'Comment' => $ApproveComment,
                        'ApproverName' => $NameApproval
                    ]);
                    $beritaAcara->update([
                        'DocStatus' => 'Completed'
                    ]);
                    $baApps->update([
                        'ApprovalStatus' => 'Approved'
                    ]);
                    $this->uploadFile($beritaAcara);
                    return ResponseFormatter::success($baApps, 'Final approval status updated.');
                }
            }
            //done cek full routing approval IT3
            elseif ($checkApprovalList->Approval == 'DeptHead,DivHead,Director') {
                if ($baAppWfs->ApprovalLevel == 'Checker' && $baAppWfs->ApprovalType == 'CHECK') {
                    //update status and date send
                    $baAppWfs->update([
                        'Action' => $ApproveAction,
                        'ActionDate' => $formattedDate,
                        'Comment' => $ApproveComment,
                        'ApproverName' => $NameApproval
                    ]);

                    $CheckBaAppWfs = BaAppWf::where('ba_app_id', $baApps->id)->where('Action', null)->orderBy('id', 'asc')->get();
                    $nextApproval = $CheckBaAppWfs->first();

                    $this->processNextApproval($nextApproval, $project, $beritaAcara, $baAppWfs);
                } elseif ($baAppWfs->ApprovalLevel == 'Depthead' && $baAppWfs->ApprovalType == 'FIRST RESPONSE') {
                    //update status and date send
                    $baAppWfs->update([
                        'Action' => $ApproveAction,
                        'ActionDate' => $formattedDate,
                        'Comment' => $ApproveComment,
                        'ApproverName' => $NameApproval
                    ]);
                    $CheckBaAppWfs = BaAppWf::where('ba_app_id', $baApps->id)->where('Action', null)->orderBy('id', 'asc')->get();
                    $nextApproval = $CheckBaAppWfs->first();

                    $this->processNextApproval($nextApproval, $project, $beritaAcara, $baAppWfs);
                } elseif ($baAppWfs->ApprovalLevel == 'Divhead' && $baAppWfs->ApprovalType == 'FIRST RESPONSE') {
                    //update status and date send
                    $baAppWfs->update([
                        'Action' => $ApproveAction,
                        'ActionDate' => $formattedDate,
                        'Comment' => $ApproveComment,
                        'ApproverName' => $NameApproval
                    ]);
                    $CheckBaAppWfs = BaAppWf::where('ba_app_id', $baApps->id)->where('Action', null)->orderBy('id', 'asc')->get();
                    $nextApproval = $CheckBaAppWfs->first();

                    $this->processNextApproval($nextApproval, $project, $beritaAcara, $baAppWfs);
                } elseif ($baAppWfs->ApprovalLevel == 'Director' && $baAppWfs->ApprovalType == 'FIRST RESPONSE') {
                    //update status and date send
                    $baAppWfs->update([
                        'Action' => $ApproveAction,
                        'ActionDate' => $formattedDate,
                        'Comment' => $ApproveComment,
                        'ApproverName' => $NameApproval
                    ]);

                    $beritaAcara->update([
                        'DocStatus' => 'Completed'
                    ]);

                    $baApps->update([
                        'ApprovalStatus' => 'Approved'
                    ]);
                    $this->uploadFile($beritaAcara);
                    return ResponseFormatter::success($baApps, 'Final approval status updated.');
                }
            }
        } elseif (count($approvalList) == 5 && $approvalList[0]->AppLevel == 'Checker') {
            // SP returns 5 rows: [0]=Checker [1]=Depthead [2]=Checker [3]=Divhead [4]=Director
            if ($checkApprovalList->Approval == 'DeptHead,DivHead,Director') {
                if ($baAppWfs->ApprovalLevel == 'Checker' && $baAppWfs->ApprovalType == 'CHECK') {
                    $baAppWfs->update([
                        'Action' => $ApproveAction,
                        'ActionDate' => $formattedDate,
                        'Comment' => $ApproveComment,
                        'ApproverName' => $NameApproval
                    ]);

                    $CheckBaAppWfs = BaAppWf::where('ba_app_id', $baApps->id)->where('Action', null)->orderBy('id', 'asc')->get();
                    $nextApproval = $CheckBaAppWfs->first();
                    $this->processNextApproval($nextApproval, $project, $beritaAcara, $baAppWfs);
                } elseif ($baAppWfs->ApprovalLevel == 'Depthead' && $baAppWfs->ApprovalType == 'FIRST RESPONSE') {
                    $baAppWfs->update([
                        'Action' => $ApproveAction,
                        'ActionDate' => $formattedDate,
                        'Comment' => $ApproveComment,
                        'ApproverName' => $NameApproval
                    ]);

                    $CheckBaAppWfs = BaAppWf::where('ba_app_id', $baApps->id)->where('Action', null)->orderBy('id', 'asc')->get();
                    $nextApproval = $CheckBaAppWfs->first();
                    $this->processNextApproval($nextApproval, $project, $beritaAcara, $baAppWfs);
                } elseif ($baAppWfs->ApprovalLevel == 'Divhead' && $baAppWfs->ApprovalType == 'FIRST RESPONSE') {
                    $baAppWfs->update([
                        'Action' => $ApproveAction,
                        'ActionDate' => $formattedDate,
                        'Comment' => $ApproveComment,
                        'ApproverName' => $NameApproval
                    ]);

                    $CheckBaAppWfs = BaAppWf::where('ba_app_id', $baApps->id)->where('Action', null)->orderBy('id', 'asc')->get();
                    $nextApproval = $CheckBaAppWfs->first();
                    $this->processNextApproval($nextApproval, $project, $beritaAcara, $baAppWfs);
                } elseif ($baAppWfs->ApprovalLevel == 'Director' && $baAppWfs->ApprovalType == 'FIRST RESPONSE') {
                    $baAppWfs->update([
                        'Action' => $ApproveAction,
                        'ActionDate' => $formattedDate,
                        'Comment' => $ApproveComment,
                        'ApproverName' => $NameApproval
                    ]);

                    $beritaAcara->update([
                        'DocStatus' => 'Completed'
                    ]);

                    $baApps->update([
                        'ApprovalStatus' => 'Approved'
                    ]);
                    $this->uploadFile($beritaAcara);
                    return ResponseFormatter::success($baApps, 'Final approval status updated.');
                }
            }
        }

        // Fallback safety: jika kombinasi SP / matrix tidak match dengan if-else di atas,
        // tapi approver ini adalah Director ATAU approver terakhir yang pending:
        $remainingPending = BaAppWf::where('ba_app_id', $baApps->id)
            ->where('id', '!=', $baAppWfs->id)
            ->whereNull('Action')
            ->count();

        if ($baAppWfs->ApprovalLevel == 'Director' || $remainingPending === 0) {
            Log::info('updateApprovalStatusApproved: fallback final approval triggered', [
                'ba_app_id'      => $baApps->id,
                'wf_id'          => $baAppWfs->id,
                'approval_level' => $baAppWfs->ApprovalLevel,
                'sp_count'       => count($approvalList),
                'matrix'         => $checkApprovalList->Approval ?? null,
            ]);

            $baAppWfs->update([
                'Action'       => $ApproveAction,
                'ActionDate'   => $formattedDate,
                'Comment'      => $ApproveComment,
                'ApproverName' => $NameApproval,
            ]);

            $beritaAcara->update([
                'DocStatus' => 'Completed',
            ]);

            $baApps->update([
                'ApprovalStatus' => 'Approved',
            ]);

            try {
                $this->uploadFile($beritaAcara);
            } catch (\Throwable $e) {
                Log::error('uploadFile error during final approval: ' . $e->getMessage(), [
                    'ba_id' => $beritaAcara->id,
                ]);
            }

            return ResponseFormatter::success($baApps, 'Final approval status updated.');
        }

            Log::warning('updateApprovalStatusApproved: unhandled workflow combination', [
                'ba_app_id'      => $baApps->id,
                'wf_id'          => $baAppWfs->id,
                'approval_level' => $baAppWfs->ApprovalLevel,
                'sp_count'       => count($approvalList),
                'first_level'    => $approvalList[0]->AppLevel ?? null,
                'matrix'         => $checkApprovalList->Approval ?? null,
            ]);

            return ResponseFormatter::success($baApps, 'Approval status updated.');
    }

    private function processNextApproval($nextApproval, $project, $beritaAcara, $baAppWfs)
    {
        if (!$nextApproval) {
            Log::warning('processNextApproval: nextApproval is null', [
                'ba_app_id' => $baAppWfs->ba_app_id ?? null,
            ]);
            return;
        }

        Log::info('processNextApproval started', [
            'next_approval_id' => $nextApproval->id,
            'approval_level' => $nextApproval->ApprovalLevel,
            'approver' => $nextApproval->Approver,
            'berita_acara_id' => $beritaAcara->id,
            'ba_app_id' => $baAppWfs->ba_app_id
        ]);

        $startDate = Carbon::now()->format('Y-m-d H:i:s');

        $nextApprovals = BaAppWf::find($nextApproval->id);
        if (!$nextApprovals) {
            Log::warning('processNextApproval: nextApprovals record not found', [
                'id' => $nextApproval->id,
            ]);
            return;
        }

        $currency = Currency::where('CursExchange', $project->Currency)->first();
        $progressValue = ($currency && $currency->Value > 0)
            ? $beritaAcara->ProgressValue / $currency->Value
            : $beritaAcara->ProgressValue;

        $checkApprovalList = MasterMatrixApproval::getByProgressValue($progressValue, $project->ProjectName)->first()
            ?: MasterMatrixApproval::getByProgressValue(100000)->first();

        //check approval list with value progress static
        $dbName = config('database.connections.mysql.database', env('DB_DATABASE', 'db_docapp'));
        $approvalList = DB::select("CALL `{$dbName}`.SP_GetApprovalByDeptLevel(?, ?)", [
            $project->DeptId,
            $checkApprovalList->Approval
        ]);

        // dd($nextApprovals);

        $dayLimitP1Notif = '';
        $dayLimitP2Notif = '';
        $dayLimitP3Notif = '';

        if (count($approvalList) == 3) {

            if ($nextApprovals->ApprovalLevel == 'Depthead' && $nextApprovals->ApprovalType == 'FIRST RESPONSE') {
                //divhead
                $dayLimitP1Notif = $approvalList[1]->EmailApproval;

                //divhead + depthead
                if (isset($approvalList[1]->EmailApproval)) {
                    $dayLimitP2Notif .= trim($approvalList[1]->EmailApproval) . '; ';
                }
                if (isset($approvalList[2]->EmailApproval)) {
                    $dayLimitP2Notif .= trim($approvalList[2]->EmailApproval) . '; ';
                }

                // depthead +divhead + director
                if (isset($approvalList[1]->EmailApproval)) {
                    $dayLimitP3Notif .= trim($approvalList[1]->EmailApproval) . '; ';
                }
                if (isset($approvalList[2]->EmailApproval)) {
                    $dayLimitP3Notif .= trim($approvalList[2]->EmailApproval) . '; ';
                }
            } elseif ($nextApprovals->ApprovalLevel == 'Divhead' && $nextApprovals->ApprovalType == 'FIRST RESPONSE') {
                //director
                if (isset($approvalList[2]->EmailApproval)) {
                    $dayLimitP1Notif = $approvalList[2]->EmailApproval;
                }

                //divhead + director
                if (isset($approvalList[1]->EmailApproval)) {
                    $dayLimitP2Notif .= trim($approvalList[1]->EmailApproval) . '; ';
                }
                if (isset($approvalList[2]->EmailApproval)) {
                    $dayLimitP2Notif .= trim($approvalList[2]->EmailApproval) . '; ';
                }

                // divhead + director + depthead
                if (isset($approvalList[1]->EmailApproval)) {
                    $dayLimitP3Notif .= trim($approvalList[1]->EmailApproval) . '; ';
                }
                if (isset($approvalList[2]->EmailApproval)) {
                    $dayLimitP3Notif .= trim($approvalList[2]->EmailApproval) . '; ';
                }
            } elseif ($nextApprovals->ApprovalLevel == 'Director' && $nextApprovals->ApprovalType == 'FIRST RESPONSE') {
                //director
                $dayLimitP1Notif = $approvalList[2]->EmailApproval;

                //divhead + director
                if (isset($approvalList[1]->EmailApproval)) {
                    $dayLimitP2Notif .= trim($approvalList[1]->EmailApproval) . '; ';
                }
                if (isset($approvalList[2]->EmailApproval)) {
                    $dayLimitP2Notif .= trim($approvalList[2]->EmailApproval) . '; ';
                }

                // divhead + director + depthead
                if (isset($approvalList[1]->EmailApproval)) {
                    $dayLimitP3Notif .= trim($approvalList[1]->EmailApproval) . '; ';
                }
                if (isset($approvalList[2]->EmailApproval)) {
                    $dayLimitP3Notif .= trim($approvalList[2]->EmailApproval) . '; ';
                }
            }
        } elseif (count($approvalList) == 4) {
            if ($nextApprovals) {
                if ($nextApprovals->ApprovalLevel == 'Checker' && $nextApprovals->ApprovalType == 'CHECK') {
                    //divhead
                    $dayLimitP1Notif = $approvalList[1]->EmailApproval;

                    //divhead + depthead
                    if (isset($approvalList[1]->EmailApproval)) {
                        $dayLimitP2Notif .= trim($approvalList[1]->EmailApproval) . '; ';
                    }
                    if (isset($approvalList[2]->EmailApproval)) {
                        $dayLimitP2Notif .= trim($approvalList[2]->EmailApproval) . '; ';
                    }

                    // depthead +divhead + director
                    if (isset($approvalList[1]->EmailApproval)) {
                        $dayLimitP3Notif .= trim($approvalList[1]->EmailApproval) . '; ';
                    }
                    if (isset($approvalList[2]->EmailApproval)) {
                        $dayLimitP3Notif .= trim($approvalList[2]->EmailApproval) . '; ';
                    }
                    if (isset($approvalList[3]->EmailApproval)) {
                        $dayLimitP3Notif .= trim($approvalList[3]->EmailApproval) . '; ';
                    }
                } elseif ($nextApprovals->ApprovalLevel == 'Depthead' && $nextApprovals->ApprovalType == 'FIRST RESPONSE') {
                    //divhead
                    $dayLimitP1Notif = $approvalList[2]->EmailApproval;

                    //divhead + depthead
                    if (isset($approvalList[2]->EmailApproval)) {
                        $dayLimitP2Notif .= trim($approvalList[2]->EmailApproval) . '; ';
                    }
                    if (isset($approvalList[3]->EmailApproval)) {
                        $dayLimitP2Notif .= trim($approvalList[3]->EmailApproval) . '; ';
                    }

                    // depthead +divhead + director
                    if (isset($approvalList[2]->EmailApproval)) {
                        $dayLimitP3Notif .= trim($approvalList[2]->EmailApproval) . '; ';
                    }
                    if (isset($approvalList[3]->EmailApproval)) {
                        $dayLimitP3Notif .= trim($approvalList[3]->EmailApproval) . '; ';
                    }
                } elseif ($nextApprovals->ApprovalLevel == 'Divhead' && $nextApprovals->ApprovalType == 'FIRST RESPONSE') {
                    //director
                    if (isset($approvalList[3]->EmailApproval)) {
                        $dayLimitP1Notif .= trim($approvalList[3]->EmailApproval) . '; ';
                    }

                    //divhead + director
                    if (isset($approvalList[3]->EmailApproval)) {
                        $dayLimitP2Notif .= trim($approvalList[3]->EmailApproval) . '; ';
                    }

                    // director
                    if (isset($approvalList[3]->EmailApproval)) {
                        $dayLimitP3Notif .= trim($approvalList[3]->EmailApproval) . '; ';
                    }
                } elseif ($nextApprovals->ApprovalLevel == 'Director' && $nextApprovals->ApprovalType == 'FIRST RESPONSE') {
                    //director
                    if (isset($approvalList[3]->EmailApproval)) {
                        $dayLimitP1Notif .= trim($approvalList[3]->EmailApproval) . '; ';
                    }

                    //director
                    if (isset($approvalList[3]->EmailApproval)) {
                        $dayLimitP2Notif .= trim($approvalList[3]->EmailApproval) . '; ';
                    }

                    // director
                    if (isset($approvalList[3]->EmailApproval)) {
                        $dayLimitP3Notif .= trim($approvalList[3]->EmailApproval) . '; ';
                    }
                }
            }
        } elseif (count($approvalList) == 5) {
            // SP returns 5 rows: [0]=Checker [1]=Depthead [2]=Checker [3]=Divhead [4]=Director
            if ($nextApprovals) {
                if ($nextApprovals->ApprovalLevel == 'Checker' && $nextApprovals->ApprovalType == 'CHECK') {
                    // next: depthead [1]
                    if (isset($approvalList[1]->EmailApproval)) {
                        $dayLimitP1Notif = $approvalList[1]->EmailApproval;
                    }
                    if (isset($approvalList[1]->EmailApproval)) {
                        $dayLimitP2Notif .= trim($approvalList[1]->EmailApproval) . '; ';
                    }
                    if (isset($approvalList[3]->EmailApproval)) {
                        $dayLimitP2Notif .= trim($approvalList[3]->EmailApproval) . '; ';
                    }
                    if (isset($approvalList[1]->EmailApproval)) {
                        $dayLimitP3Notif .= trim($approvalList[1]->EmailApproval) . '; ';
                    }
                    if (isset($approvalList[3]->EmailApproval)) {
                        $dayLimitP3Notif .= trim($approvalList[3]->EmailApproval) . '; ';
                    }
                    if (isset($approvalList[4]->EmailApproval)) {
                        $dayLimitP3Notif .= trim($approvalList[4]->EmailApproval) . '; ';
                    }
                } elseif ($nextApprovals->ApprovalLevel == 'Depthead' && $nextApprovals->ApprovalType == 'FIRST RESPONSE') {
                    // next: divhead [3]
                    if (isset($approvalList[3]->EmailApproval)) {
                        $dayLimitP1Notif = $approvalList[3]->EmailApproval;
                    }
                    if (isset($approvalList[3]->EmailApproval)) {
                        $dayLimitP2Notif .= trim($approvalList[3]->EmailApproval) . '; ';
                    }
                    if (isset($approvalList[4]->EmailApproval)) {
                        $dayLimitP2Notif .= trim($approvalList[4]->EmailApproval) . '; ';
                    }
                    if (isset($approvalList[3]->EmailApproval)) {
                        $dayLimitP3Notif .= trim($approvalList[3]->EmailApproval) . '; ';
                    }
                    if (isset($approvalList[4]->EmailApproval)) {
                        $dayLimitP3Notif .= trim($approvalList[4]->EmailApproval) . '; ';
                    }
                } elseif ($nextApprovals->ApprovalLevel == 'Divhead' && $nextApprovals->ApprovalType == 'FIRST RESPONSE') {
                    // next: director [4]
                    if (isset($approvalList[4]->EmailApproval)) {
                        $dayLimitP1Notif = $approvalList[4]->EmailApproval;
                    }
                    if (isset($approvalList[4]->EmailApproval)) {
                        $dayLimitP2Notif .= trim($approvalList[4]->EmailApproval) . '; ';
                    }
                    if (isset($approvalList[4]->EmailApproval)) {
                        $dayLimitP3Notif .= trim($approvalList[4]->EmailApproval) . '; ';
                    }
                } elseif ($nextApprovals->ApprovalLevel == 'Director' && $nextApprovals->ApprovalType == 'FIRST RESPONSE') {
                    // final approver [4]
                    if (isset($approvalList[4]->EmailApproval)) {
                        $dayLimitP1Notif = $approvalList[4]->EmailApproval;
                    }
                    if (isset($approvalList[3]->EmailApproval)) {
                        $dayLimitP2Notif .= trim($approvalList[3]->EmailApproval) . '; ';
                    }
                    if (isset($approvalList[4]->EmailApproval)) {
                        $dayLimitP2Notif .= trim($approvalList[4]->EmailApproval) . '; ';
                    }
                    if (isset($approvalList[1]->EmailApproval)) {
                        $dayLimitP3Notif .= trim($approvalList[1]->EmailApproval) . '; ';
                    }
                    if (isset($approvalList[3]->EmailApproval)) {
                        $dayLimitP3Notif .= trim($approvalList[3]->EmailApproval) . '; ';
                    }
                    if (isset($approvalList[4]->EmailApproval)) {
                        $dayLimitP3Notif .= trim($approvalList[4]->EmailApproval) . '; ';
                    }
                }
            }
        }


        // Trim any extra spaces
        $dayLimitP1Notif = trim($dayLimitP1Notif);
        $dayLimitP2Notif = trim($dayLimitP2Notif);
        $dayLimitP3Notif = trim($dayLimitP3Notif);

        // dd($dayLimitP1Notif, $dayLimitP2Notif, $dayLimitP3Notif);

        $messageBody = $this->constructApprovalMessage($nextApprovals, $beritaAcara, $project, $baAppWfs);
        $messageBodyEmail = $this->constructApprovalMessageHtml($nextApprovals, $beritaAcara, $project, $baAppWfs);
        // Prepare data for sending approval notification
        $data = $this->prepareApprovalData($nextApprovals, $beritaAcara, $project, $messageBody, $messageBodyEmail, $dayLimitP1Notif, $dayLimitP2Notif, $dayLimitP3Notif);


        if (count($approvalList) == 4 && $nextApprovals->ApprovalLevel == 'Director' && $nextApprovals->ApprovalType == 'FIRST RESPONSE') {
            $data['LastApproval'] = true;
        } elseif (count($approvalList) == 5 && $nextApprovals->ApprovalLevel == 'Director' && $nextApprovals->ApprovalType == 'FIRST RESPONSE') {
            $data['LastApproval'] = true;
        } elseif (count($approvalList) == 3 && $nextApprovals->ApprovalLevel == 'Divhead' && $nextApprovals->ApprovalType == 'FIRST RESPONSE') {
            $data['LastApproval'] = true;
        } elseif (count($approvalList) == 3 && $nextApprovals->ApprovalLevel == 'Depthead' && $nextApprovals->ApprovalType == 'FIRST RESPONSE') {
            $data['LastApproval'] = true;
        }

        $nextApprovals->update([
            'DateSend' => $startDate,
            'MsgBody' => $messageBody,
            'MsgBodyEmail' => $messageBodyEmail,
            'DayLimitP1Notif' => $dayLimitP1Notif,
            'DayLimitP2Notif' => $dayLimitP2Notif,
            'DayLimitP3Notif' => $dayLimitP3Notif,
            'DayLimit' => 3,
            'UpdatedBy' => 'SYS',
        ]);

        $url = setting('power_automate_approval');

        Log::info('Sending approval notification', [
            'next_approval_id' => $nextApprovals->id,
            'approval_level' => $nextApprovals->ApprovalLevel,
            'approver' => $data['Approver'],
            'title' => $data['Title'],
            'wf_id' => $data['WfId'],
            'approval_id' => $data['ApprovalId']
        ]);

        if (! app()->environment('production')) {
            Log::info('Skip approval notification (non-production)', [
                'env' => app()->environment(),
                'next_approval_id' => $nextApprovals->id,
                'approver' => $data['Approver'],
            ]);

            return;
        }

        // Send the approval notification
        $response = Http::post($url, $data);

        if ($response->successful()) {
            Log::info('Approval notification sent successfully', [
                'next_approval_id' => $nextApprovals->id,
                'response_status' => $response->status()
            ]);
        } else {
            Log::error('Failed to send approval notification', [
                'next_approval_id' => $nextApprovals->id,
                'response_status' => $response->status(),
                'response_body' => $response->body()
            ]);
        }
    }


    private function constructApprovalMessage($next, $beritaAcara, $project, $baAppWfs)
    {
        $listBappApproval = BaAppWf::where('ba_app_id', $baAppWfs->ba_app_id)->get();

        $currency = $project->Currency ?? 'IDR';
        $currencyPrefix = str_starts_with(strtoupper((string) $currency), 'USD') ? '$' : 'Rp';
        $rawProgressValue = (float) $beritaAcara->ProgressValue;
        $rawProjectValue = (float) $project->ProjectValue;

        $nilaiTagihan = number_format($rawProgressValue, 0, ',', '.');
        $terbilangNilaiTagihan = convertCurrencyToWords($rawProgressValue, $currency);

        $nilaiPekerjaan = number_format($rawProjectValue, 0, ',', '.');
        $terbilangNilaPekerjaan = convertCurrencyToWords($rawProjectValue, $currency);

        // Construct the message body for the approval notification
        $message = "Mohon dapat dilakukan proses persetujuan {$beritaAcara->BAType} atas:\n\n" .
            "Nama Pekerjaan: {$project->ProjectName}\n" .
            "Nilai Pekerjaan: {$currencyPrefix} {$nilaiPekerjaan} ({$terbilangNilaPekerjaan})\n" .
            "Progres: {$beritaAcara->WorkProgressPercent} %\n" .
            "Nilai Tagihan: {$currencyPrefix} {$nilaiTagihan} ({$terbilangNilaiTagihan})\n" .
            "Dokumen telah dilakukan verifikasi dan/atau persetujuan:\n\n" .
            "| Name               | Approval            | Status | Tanggal |\n" .
            "|--------------------|---------------------|--------|---------|\n";

        foreach ($listBappApproval as $approval) {
            $approvalLevelDescription = '';
            $approvalStatus = '';
            $approvalDate = $approval->ActionDate != null ? Carbon::parse($approval->ActionDate)->format('d-m-Y') : '';

            switch ($approval->ApprovalLevel) {
                case 'Checker':
                    $approvalLevelDescription = 'Reviewer';
                    break;
                case 'Depthead':
                    $approvalLevelDescription = 'Department Head';
                    break;
                case 'Divhead':
                    $approvalLevelDescription = 'Division Head';
                    break;
                case 'Director':
                    $approvalLevelDescription = 'Director';
                    break;
                default:
                    $approvalLevelDescription = '';
                    break;
            }

            switch ($approval->Action) {
                case 'APP':
                    $approvalStatus = 'Approve';
                    break;
                case 'REJ':
                    $approvalStatus = 'Reject';
                    break;
            }

            // Append the approval details to the message body
            $message .= "| " . $approval->ApproverName . "| " . $approvalLevelDescription . " | " . $approvalStatus . " | " .  $approvalDate  . " |\n";
        }

        return $message;
    }

    private function prepareApprovalData($nextApprovals, $beritaAcara, $project, $messageBody, $messageBodyEmail, $dayLimitP1Notif, $dayLimitP2Notif, $dayLimitP3Notif)
    {
        $baApp = BaApp::where('id', $nextApprovals->ba_app_id)->first();

        //title
        $VendorName = $project->vendor?->VendorName ?? 'Unknown Vendor';
        $baType = $beritaAcara->BAType;
        $DocNum = $beritaAcara->DocNum;
        $PONum = $project->getConcatenatedPONums();

        // dd($PONum);

        $modifiedString = str_replace('/', '', $beritaAcara->DocNum);
        //attachment
        $attacment = Attachment::where('berita_acara_id', $beritaAcara->id)->where('AttchName', 'like', '%' .  $modifiedString . '_AllAttachment.pdf' . '%')->first();

        $createdBy = $project->vendor?->EmailPIC ?? $project->vendor?->Email ?? '';
        $attchPath = ($baApp && $baApp->AttachmentPath && $baApp->AttachmentName)
            ? 'AppDigDat/' . $baApp->AttachmentPath . '/' . $baApp->AttachmentName
            : '';

        // Prepare data for sending approval notification
        return [
            'Title' =>  $baType . ' No.' . $DocNum . 'PT ' . $VendorName . ' - PO ' . $PONum,
            'StartDate' => Carbon::now()->format('Y-m-d H:i:s'),
            'ApprovalName' => 'BAST',
            'ApprovalType' => 'FIRST RESPONSE',
            'ApprovalId' => $nextApprovals->ba_app_id,
            'WfId' => $nextApprovals->id,
            'MsgBody' => $messageBody,
            'MsgBodyHtml' => $messageBodyEmail,
            'AttchmentPath' => $attchPath,
            'Attchment1Name' => $attacment?->AttchName ?? '',
            'Approver' => $nextApprovals->Approver,
            'UrlCallback' => rtrim(config('app.url'), '/') . '/api/updateWf',
            'CreatedBy' => $createdBy,
            'DayLimit' => 3,
            'DayLimitP1Notif' => $dayLimitP1Notif,
            'DayLimitP2Notif' => $dayLimitP2Notif,
            'DayLimitP3Notif' => $dayLimitP3Notif,
            'LastApproval' => false,
            'Key' => setting('power_automate_notification_key'),
        ];
    }


    private function constructApprovalMessageHtml($nextApprovals, $beritaAcara, $project, $baAppWfs)
    {
        $listBappWfsApproval = BaAppWf::where('ba_app_id', $nextApprovals->ba_app_id)
            ->get();

        //message body
        $ApprovalLevel = $nextApprovals->ApprovalLevel;
        $namaPekerjaan = $project->ProjectName;
        $progres =  $beritaAcara->WorkProgressPercent;
        $kumulatifProgres = $beritaAcara->WorkProgressPercent;
        $namaPengirim = $project->PICName;
        $jabatanPengirim = $project->PICPosition;
        $namaPerusahaan = $project->vendor?->VendorName ?? 'Unknown Vendor';


        $currency = $project->Currency ?? 'IDR';
        $currencyPrefix = str_starts_with(strtoupper((string) $currency), 'USD') ? '$' : 'Rp';
        $rawProgressValue = (float) $beritaAcara->ProgressValue;
        $rawProjectValue = (float) $project->ProjectValue;

        $nilaiTagihan = number_format($rawProgressValue, 0, ',', '.');
        $terbilangNilaiTagihan = convertCurrencyToWords($rawProgressValue, $currency);

        $nilaiPekerjaan = number_format($rawProjectValue, 0, ',', '.');
        $terbilangNilaiPekerjaan = convertCurrencyToWords($rawProjectValue, $currency);


        //title
        $VendorName = $project->vendor?->VendorName ?? 'Unknown Vendor';
        $baType = $beritaAcara->BAType;

        $messageBodyEmail = '
            <div><font color="#000000" style="">Dear Bapak/Ibu {approval_level},</font></div>
            <div><font color="#000000" style=""><br></font></div>
            <div><font color="#000000" style="">Mohon dapat dilakukan proses persetujuan BAPP atas:</font></div>
            <div><font color="#000000" style=""><br></font></div>
            <table>
                <tr>
                    <td>Nama Pekerjaan</td>
                    <td>:</td>
                    <td>{nama_pekerjaan}</td>
                </tr>
                <tr>
                    <td>Nilai Pekerjaan</td>
                    <td>:</td>
                    <td>' . $currencyPrefix . ' {nilai_pekerjaan} (' . $terbilangNilaiPekerjaan . ')</td>
                </tr>
                <tr>
                    <td>Nama Vendor</td>
                    <td>:</td>
                    <td>{vendor_name}</td>
                </tr>
                <tr>
                    <td>Progres</td>
                    <td>:</td>
                    <td>{progres} %</td>
                </tr>
                <tr>
                    <td>Nilai Tagihan</td>
                    <td>:</td>
                    <td>' . $currencyPrefix . ' {nilai_tagihan} (' . $terbilangNilaiTagihan . ')</td>
                </tr>
                <tr>
                    <td>Kumulatif Progres</td>
                    <td>:</td>
                    <td>{kumulatif_progres} %</td>
                </tr>
            </table>
            <div><font color="#000000" style=""><br></font></div>
            <div><font color="#000000" style="">Dokumen telah dilakukan verifikasi dan/atau persetujuan:</font></div>
            <div><font color="#000000" style=""><br></font></div>
            <div>
                <table style="width:100%" cellpadding="0" cellspacing="0">
                    <tr style="background-color:#e6f1fe">
                        <th align="center"
                    style="font-size: 13px; font-weight:bold;color: #000000;height:20px; padding-left:2px; padding-right:2px; border-right: 1px solid #C1C1C1; border-top: 1px solid #C1C1C1; border-left: 0px none; ">Name</th>
                        <th align="center"
                    style="font-size: 13px; font-weight:bold;color: #000000;height:20px; padding-left:2px; padding-right:2px; border-right: 1px solid #C1C1C1; border-top: 1px solid #C1C1C1; border-left: 0px none; ">Approval</th>
                        <th align="center"
                    style="font-size: 13px; font-weight:bold;color: #000000;height:20px; padding-left:2px; padding-right:2px; border-right: 1px solid #C1C1C1; border-top: 1px solid #C1C1C1; border-left: 0px none; ">Status</th>
                        <th align="center"
                    style="font-size: 13px; font-weight:bold;color: #000000;height:20px; padding-left:2px; padding-right:2px; border-right: 1px solid #C1C1C1; border-top: 1px solid #C1C1C1; border-left: 0px none; ">Tanggal</th>
                    </tr>';

        foreach ($listBappWfsApproval as $approval) {
            $approvalLevelDescription = '';
            $approvalStatus = '';
            $approvalDate = $approval->ActionDate != null ? Carbon::parse($approval->ActionDate)->format('d-m-Y') : '';
            // Access ApprovalLevel from the baAppWfs relationship
            switch ($approval->ApprovalLevel) {
                case 'Checker':
                    $approvalLevelDescription = 'Reviewer';
                    break;
                case 'Depthead':
                    $approvalLevelDescription = 'Department Head';
                    break;
                case 'Divhead':
                    $approvalLevelDescription = 'Division Head';
                    break;
                case 'Director':
                    $approvalLevelDescription = 'Director';
                    break;
                default:
                    $approvalLevelDescription = 'Unknown Approval Level'; // Optional: provide a default description
                    break;
            }

            switch ($approval->Action) {
                case 'APP':
                    $approvalStatus = 'Approve';
                    break;
                case 'REJ':
                    $approvalStatus = 'Reject';
                    break;
            }

            // Append the row to the message body
            $messageBodyEmail .= '
                            <tr>
                                <td style="padding: 8px;">' . $approval->ApproverName . '</td>
                                <td style="padding: 8px;">' . $approvalLevelDescription . '</td>
                                <td style="padding: 8px;">' . $approvalStatus . '</td>
                                <td style="padding: 8px;">' . $approvalDate . '</td>
                            </tr>';
        }
        $messageBodyEmail .= '</table>
            </div>';

        $messageBodyEmail = str_replace(
            ['{ba_type}', '{approval_level}', '{nama_pekerjaan}', '{nilai_pekerjaan}', '{vendor_name}', '{progres}', '{nilai_tagihan}', '{kumulatif_progres}',  '{nama_pengirim}', '{jabatan_pengirim}', '{nama_perusahaan}'],
            [$baType, $ApprovalLevel, $namaPekerjaan, $nilaiPekerjaan, $VendorName, $progres, $nilaiTagihan, $kumulatifProgres, $namaPengirim, $jabatanPengirim, $namaPerusahaan],
            $messageBodyEmail
        );

        return $messageBodyEmail;
    }

    private function logSharePointUploadFailed($response, $beritaAcara): void
    {
        Log::error('SharePoint upload failed, last approval notification NOT sent to vendor', [
            'berita_acara_id' => $beritaAcara->id,
            'doc_num'         => $beritaAcara->DocNum,
            'status'          => $response->status(),
            'body'            => substr($response->body(), 0, 500),
        ]);
    }

    private function sendNotificationLastApprovalToVendor($beritaAcara, $folderPath, $baAppWfs)
    {
        $modifiedString = str_replace('/', '', $beritaAcara->DocNum);

        $filename = 'BAPPBAST - ' . strtoupper($modifiedString) . '_FullApprove.pdf';

        $project = Project::with(['vendor'])->where('id', $beritaAcara->project_id)->first();

        // **APPROVAL TRACKING UPDATE**
        // Update ba_apps table with final approval tracking data
        $baApp = BaApp::where('berita_acara_id', $beritaAcara->id)->first();

        if ($baApp) {
            $finalApprovedAt = Carbon::now();

            // Calculate total approval days from first submission to final approval
            $totalApprovalDays = 0;
            if ($baApp->first_submitted_at) {
                $totalApprovalDays = Carbon::parse($baApp->first_submitted_at)
                    ->diffInDays($finalApprovedAt);
            }

            // Calculate and update resubmission count from historyBaAppWfs
            $resubmissionCount = $baApp->calculateResubmissionCount();

            // Update ba_apps with final approval tracking data
            $baApp->update([
                'ApprovalStatus' => 'Approved',
                'final_approved_at' => $finalApprovedAt,
                'total_approval_days' => $totalApprovalDays,
                'resubmission_count' => $resubmissionCount,
                'is_fully_approved' => true,
                'UpdatedBy' => 'SYS'
            ]);

            // Log the final approval tracking
            Log::info("Final approval tracking updated for BeritaAcara ID: {$beritaAcara->id}", [
                'berita_acara_id' => $beritaAcara->id,
                'ba_app_id' => $baApp->id,
                'doc_num' => $beritaAcara->DocNum,
                'final_approved_at' => $finalApprovedAt,
                'total_approval_days' => $totalApprovalDays,
                'resubmission_count' => $resubmissionCount,
                'total_submissions' => $baApp->getTotalSubmissionCount(),
                'first_submitted_at' => $baApp->first_submitted_at,
                'history_workflows_count' => $baApp->historyBaAppWfs()->count(),
                'active_workflows_count' => $baApp->baAppWfs()->count()
            ]);
        }

        $url = setting('power_automate_email');
        $msgBody = View::make('email.notif', [
            'project' => $project,
            'beritaAcara' => $beritaAcara,
            'baAppWfs' => $baAppWfs
        ])->render();

        // Safely retrieve vendor email
        $vendorEmail = trim($project->vendor->Email ?? '');

        // Safely collect internal approvers' emails
        $approverEmails = $baAppWfs->pluck('Approver')
            ->filter(fn($email) => !empty($email) && filter_var(trim($email), FILTER_VALIDATE_EMAIL))
            ->unique()
            ->values()
            ->all();

        // Determine SendTo and SendCC
        if (!empty($vendorEmail)) {
            $sendTo = $vendorEmail;
            $sendCC = implode(';', $approverEmails);
        } else {
            // Fallback if vendor email is missing
            $sendTo = $approverEmails[0] ?? '';
            $sendCC = implode(';', array_slice($approverEmails, 1));
            $projectId = $project->id ?? 'unknown';
            Log::warning("Vendor email missing for Project ID {$projectId}. Falling back SendTo to approver.", [
                'berita_acara_id' => $beritaAcara->id,
                'fallback_sendTo' => $sendTo,
            ]);
        }

        $data = [
            'Title' => 'BAST ' . strtoupper($project->ProjectName ?? '') . ' - ' . strtoupper($modifiedString),
            'AttchmentPath' => $folderPath,
            'AttchmentName' => $filename,
            'MsgBody' => $msgBody,
            'SendTo' => $sendTo,
            'SendCC' => $sendCC,
            'Key' => setting('power_automate_notification_key'), // Key for security
        ];

        Log::info("Sending last approval notification to vendor", [
            'berita_acara_id' => $beritaAcara->id,
            'send_to' => $sendTo,
            'send_cc' => $sendCC,
        ]);

        if (! app()->environment('production')) {
            Log::info('Skip last approval notification to vendor (non-production)', [
                'env' => app()->environment(),
                'berita_acara_id' => $beritaAcara->id,
                'send_to' => $sendTo,
                'send_cc' => $sendCC,
            ]);

            return;
        }

        $response = Http::post($url, $data);

        if ($response->successful()) {
            Log::info("Last approval notification sent successfully via Power Automate", [
                'berita_acara_id' => $beritaAcara->id,
                'status' => $response->status()
            ]);
        } else {
            Log::error("Failed to send last approval notification via Power Automate", [
                'berita_acara_id' => $beritaAcara->id,
                'status' => $response->status(),
                'body' => $response->body()
            ]);
        }
    }


    private function uploadFile($beritaAcara)
    {

         $matchedProjectPOs = collect();
        $totalMatchedValue = 0;

        // Fetch the project with related data
        $project = Project::with(['projectPos', 'vendor'])->where('id', $beritaAcara->project_id)->first();

          // Check if the project exists
        if (! $project) {
            return response()->json(['error' => 'Project not found'], 404);
        }
        $baApps = BaApp::where('berita_acara_id', $beritaAcara->id)->first();

        $baAppWfs = $baApps
                ? BaAppWf::where('ba_app_id', $baApps->id)
                    ->where('Action', 'APP')
                    ->orderBy('id', 'asc')
                    ->get()
                : collect();
        // Calculate total progress value
        $beritaAcaraProgress = BeritaAcara::where('project_id', $project->id)->get();
        $totalProgressValue = $beritaAcaraProgress->sum('ProgressValue');

               // Check if Berita Acara exists

        // dd($matchedProjectPOs);
        if (! $beritaAcara) {
            return response()->json(['error' => 'Berita Acara not found'], 404);
        }

        // Standardized PO Number and Value logic
        $worksheetBa = $beritaAcara->worksheetBa;
        $poNums = $worksheetBa->pluck('PONum')->filter()->unique()->values();
        $poNumsString = $poNums->isEmpty() ? '-' : $poNums->implode(', ');

        // Calculate Nilai PO from worksheetBa
        $totalMatchedValue = 0;
        if ($poNums->isNotEmpty()) {
            $totalMatchedValue = ProjectPO::where('project_id', $beritaAcara->project_id)
                ->whereIn('PONum', $poNums)
                ->sum('TotalValue');
        }

        // Fallback to ProjectValue if no worksheetBa or totalMatchedValue is 0
        if ($totalMatchedValue == 0) {
            $totalMatchedValue = $project->ProjectValue;
        }

        $currency = $project->Currency ?? 'IDR';
        $rawNilaiTagihan = (float) $beritaAcara->NilaiTagihan;

        if ($beritaAcara->BAType == 'BAST') {
            if ($beritaAcara->BAType == 'BAST' && $project->WithRetency == 1) {
                $retency = $project->PercentRetency;
            } else {
                $retency = 0;
            }
            $beritaAcara['WorkProgressPercentWithRetency'] = $beritaAcara->WorkProgressPercent - $retency;
            $beritaAcara['kumulatifProgress'] = $beritaAcara->WorkProgressPercent;
            $rawNilaiWithRetency = ($project->ProjectValue * ($beritaAcara->WorkProgressPercent - $retency)) / 100;
            $beritaAcara['nilaiTagihanWithRetency'] = number_format($rawNilaiWithRetency, 0, ',', '.');
            $beritaAcara['terbilangNilaiTagihanWithRetency'] = convertCurrencyToWords($rawNilaiWithRetency, $currency);

            $percentageKumulatif = $totalMatchedValue > 0
                ? ($totalProgressValue / $totalMatchedValue) * 100
                : 0;

        } elseif ($beritaAcara->BAType == 'BAPP') {
             // Calculate percentage from nilaiTagihan / nilaiPekerjaan * 100
            $persentaseNilaiPeriodik = $totalMatchedValue > 0
                ? ($beritaAcara->ProgressValue / $totalMatchedValue) * 100
                : 0;

                // Format percentage with 2 decimal places
            $beritaAcara['persentaseNilaiPeriodik'] = number_format($persentaseNilaiPeriodik, 2, '.', '.');

            // Calculate total value of projectPos
            $nilaiPerkiraan = number_format($totalMatchedValue, 0, ',', '.');
            $project['TotalValuePO'] = $nilaiPerkiraan;
            $project['terbilangTotalValuePO'] = convertCurrencyToWords((float) $totalMatchedValue, $currency);
            $percentageKumulatif = $totalMatchedValue > 0
                ? ($totalProgressValue / $totalMatchedValue) * 100
                : 0;

        }

          $isActiveAdjustment = $beritaAcara->isAdjusmentActive;
        $adjusment = $beritaAcara->adjusment;
        $adjustmentMode = $beritaAcara->adjustmentMode;

          if ($isActiveAdjustment == 1) {
            // Format values and convert to words
            $formattedIDR = number_format($rawNilaiTagihan, 0, ',', '.');
            $nilaiTagihan = $formattedIDR;
            $terbilangNilaiTagihan = convertCurrencyToWords($rawNilaiTagihan, $currency);

            $beritaAcara['nilaiTagihan'] = $nilaiTagihan;
            $beritaAcara['terbilangNilaiTagihan'] = $terbilangNilaiTagihan;

            $formattedIDR2 = number_format($totalMatchedValue ?? 0, 0, ',', '.');
            $nilaiPekerjaan = $formattedIDR2;
            $terbilangNilaPekerjaan = convertCurrencyToWords((float) ($totalMatchedValue ?? 0), $currency);

            // Add formatted values to project and beritaAcara
            $project['nilaiPekerjaan'] = $nilaiPekerjaan;
            $project['terbilangNilaPekerjaan'] = $terbilangNilaPekerjaan;

            // $formattedIDR3 = number_format($beritaAcara->NilaiTagihan, 0, ',', '.');
            // $nilaiTagihan1 = $formattedIDR3;
            // $terbilangNilaiTagihan1 = convertIDRToWords(convertToInteger($nilaiTagihan1));

            $TotalPotonganUangMuka = $rawNilaiTagihan * ((float) $beritaAcara->PotonganUangMuka / 100);

            $beritaAcara['TotalPotonganUangMuka'] = number_format($TotalPotonganUangMuka, 0, ',', '.');
            $beritaAcara['terbilangTotalPotonganUangMuka'] = convertCurrencyToWords($TotalPotonganUangMuka, $currency);

            $TotalPotonganRetensi = 0.0;
            if ($project->WithPotongDiakhir == 1 || $project->WithPotongProposional == 1) {

                $TotalPotonganRetensi = $rawNilaiTagihan * ((float) $beritaAcara->PotonganRetensi / 100);
                $formattedIDR5 = number_format($TotalPotonganRetensi, 0, ',', '.');
                $terbilangTotalPotonganRetensi = convertCurrencyToWords($TotalPotonganRetensi, $currency);
                $beritaAcara['TotalPotonganRetensi'] = $formattedIDR5;
                $beritaAcara['terbilangTotalPotonganRetensi'] = $terbilangTotalPotonganRetensi;
            }

            $nilaiTagihan1 = $rawNilaiTagihan - $TotalPotonganUangMuka - $TotalPotonganRetensi;

            $formattedIDR3 = number_format($nilaiTagihan1 ?? 0, 0, ',', '.');
            $beritaAcara['NilaiTagihan'] = $formattedIDR3;
            $terbilangNilaiTagihan1 = convertCurrencyToWords($nilaiTagihan1, $currency);
            $beritaAcara['terbilangNilaiTagihan1'] = $terbilangNilaiTagihan1;
            $rawCurrentInvoice = (float) ($nilaiTagihan1 ?? 0);
        } else {
            // Format values and convert to words
            $rawProgress = (float) $beritaAcara->ProgressValue;
            $formattedIDR = number_format($rawProgress, 0, ',', '.');
            $nilaiTagihan = $formattedIDR;
            $terbilangNilaiTagihan = convertCurrencyToWords($rawProgress, $currency);

            $formattedIDR2 = number_format($totalMatchedValue ?? 0, 0, ',', '.');
            $nilaiPekerjaan = $formattedIDR2;
            $terbilangNilaPekerjaan = convertCurrencyToWords((float) ($totalMatchedValue ?? 0), $currency);

            // Add formatted values to project and beritaAcara
            $project['nilaiPekerjaan'] = $nilaiPekerjaan;
            $project['terbilangNilaPekerjaan'] = $terbilangNilaPekerjaan;

            $beritaAcara['nilaiTagihan'] = $nilaiTagihan;
            $beritaAcara['terbilangNilaiTagihan'] = $terbilangNilaiTagihan;

            $formattedIDR3 = number_format($rawNilaiTagihan, 0, ',', '.');
            $nilaiTagihan1 = $formattedIDR3;
            $terbilangNilaiTagihan1 = convertCurrencyToWords($rawNilaiTagihan, $currency);

            $TotalPotonganUangMuka = $rawNilaiTagihan * ((float) $beritaAcara->PotonganUangMuka / 100);

            // dd($TotalPotonganUangMuka);
            $beritaAcara['TotalPotonganUangMuka'] = number_format($TotalPotonganUangMuka, 0, ',', '.');
            $beritaAcara['terbilangTotalPotonganUangMuka'] = convertCurrencyToWords($TotalPotonganUangMuka, $currency);

            if ($project->WithPotongDiakhir == 1 || $project->WithPotongProposional == 1) {

                $TotalPotonganRetensi = $rawNilaiTagihan * ((float) $beritaAcara->PotonganRetensi / 100);
                $formattedIDR5 = number_format($TotalPotonganRetensi, 0, ',', '.');
                $terbilangTotalPotonganRetensi = convertCurrencyToWords($TotalPotonganRetensi, $currency);
                $beritaAcara['TotalPotonganRetensi'] = $formattedIDR5;
                $beritaAcara['terbilangTotalPotonganRetensi'] = $terbilangTotalPotonganRetensi;
            }

            $beritaAcara['NilaiTagihan'] = $nilaiTagihan1;
            $beritaAcara['terbilangNilaiTagihan1'] = $terbilangNilaiTagihan1;
            $rawCurrentInvoice = $rawNilaiTagihan;
        }

        $invoicePosition = calculateCumulativeInvoicePosition($beritaAcara, (float) $totalMatchedValue, $rawCurrentInvoice, $currency);
        $beritaAcara['tagihanSebelumnya'] = $invoicePosition['previousInvoices'];
        $beritaAcara['tagihanPeriodeIni'] = $invoicePosition['currentInvoice'];
        $beritaAcara['totalTagihanKumulatif'] = $invoicePosition['totalCumulativeInvoices'];
        $beritaAcara['sisaNilaiPo'] = $invoicePosition['remainingPoValue'];



        // dd($project);




        // Initialize the template variable
        // Initialize template and path variables
        $modifiedString = str_replace('/', '', $beritaAcara->DocNum);
        $documentType = strtoupper($beritaAcara->BAType ?? '') === 'BAST' ? 'bast' : 'bapp';
        $isEnglish = isEnglishProject($project);
        $viewSuffix = $isEnglish ? "{$documentType}_en" : $documentType;

        $preferredView = ($project->ContractSign == 1)
            ? "pdf.withcontract.{$viewSuffix}"
            : "pdf.withoutcontract.{$viewSuffix}";

        $viewPath = view()->exists($preferredView)
            ? $preferredView
            : (($project->ContractSign == 1) ? "pdf.withcontract.{$documentType}" : "pdf.withoutcontract.{$documentType}");

        // Generate the PDF
        $pdf = Pdf::loadView($viewPath, [
            'project' => $project,
            'beritaAcara' => $beritaAcara,
            'percentageKumulatif' => $percentageKumulatif,
            'baApps' => $baApps,
            'baAppWfs' => $baAppWfs,
            'poNumsString' => $poNumsString,
            'totalMatchedValue' => $totalMatchedValue,
            'invoicePosition' => $invoicePosition,
        ]);

        $pdfContent = $pdf->output();
        $filename = 'BAPPBAST - ' . strtoupper($modifiedString) . '_FullApprove.pdf';
        $filePath = 'pdf/' . $beritaAcara->id . '/' . $filename;

        Storage::disk('public')->put($filePath, $pdfContent);

        $path = Storage::disk('public')->path($filePath);
        $url = setting('power_automate_upload_file_sharepoint');
        $apiKey = setting('api_key_upload_file_sharepoint');
        $folderPath = 'ApprovalDoc/BAPPBAST/' . date('y') . '/' . $project->VendorId . $project->Abbreviation . '/' . str_replace('/', '', $beritaAcara->DocNum);

        $fileBytes = file_exists($path) ? file_get_contents($path) : $pdfContent;

        $response = Http::attach(
            'fileContent',
            $fileBytes,
            $filename
        )->post($url, [
            'apiKey' => $apiKey,
            'fileName' => $filename,
            'folderPath' => $folderPath,
        ]);

        if ($response->successful()) {
            $spUrl = $response->json('SpUrl') ?? '';
            // Validasi jalur SharePoint resmi: jika kosong, mengarah ke TimeSheet, atau berakhiran .html, override ke URL resmi
            if (empty($spUrl) || str_contains($spUrl, 'TimeSheet') || str_ends_with(strtolower($spUrl), '.html')) {
                $spUrl = 'https://demo.sharepoint.com/sites/DemoITApp/AppDigDat/' . $folderPath . '/' . rawurlencode($filename);
            }

            $attachment = Attachment::updateOrCreate(
                [
                    'berita_acara_id' => $beritaAcara->id,
                    'NameType' => 'FullApprove',
                ],
                [
                    'SizeKB' => $response->json('FileSize') ?? (file_exists($path) ? round(filesize($path) / 1024, 2) : 0),
                    'AttchName' => $filename,
                    'UrlPath' => $spUrl,
                    'CreatedBy' => 'SYS',
                ]
            );

            if ($attachment) {
                $this->sendNotificationLastApprovalToVendor($beritaAcara, $folderPath, $baAppWfs);
                Storage::disk('public')->deleteDirectory(dirname($filePath));
            }
        } else {
            $this->logSharePointUploadFailed($response, $beritaAcara);
        }
    }
}
