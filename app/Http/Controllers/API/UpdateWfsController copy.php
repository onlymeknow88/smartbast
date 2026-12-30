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
        // Extracting request parameters
        $Wfid = $request->WfId;
        $ApprovalId = $request->ApprovalId;
        $PublicKey = $request->PublicKey;
        $ApproveAction = $request->ApproveAction;
        $ActionDate = $request->ActionDate;
        $ApproveComment = $request->ApproveComment;
        $NameApproval = $request->NameApproval;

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
        $formattedDate = Carbon::parse($ActionDate)->format('Y-m-d H:i:s');

        //check approval list with value progress static
        $checkApprovalList = MasterMatrixApproval::getByProgressValue(100000)->first();
        $approvalList = DB::select("CALL `db_docapp`.SP_GetApprovalByDeptLevel(?, ?)", [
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
            $this->updateApprovalStatusReject($baApps, $baAppWfs, $ActionDate, $ApproveAction, $ApproveComment, $project, $beritaAcara, $NameApproval);
        } else {
            $this->updateApprovalStatusApproved($baApps, $baAppWfs, $ActionDate, $ApproveAction, $ApproveComment, $project, $beritaAcara, $NameApproval);
        }
    }

    private function updateApprovalStatusReject($baApps, $baAppWfs, $ActionDate, $ApproveAction, $ApproveComment, $project, $beritaAcara, $NameApproval)
    {
        $formattedDate = Carbon::parse($ActionDate)->format('Y-m-d H:i:s');

        $curs = Currency::where('CursExchange', $project->Currency)->first();


        $progressValue = $beritaAcara->ProgressValue / $curs->Value;

        $checkApprovalList = MasterMatrixApproval::getByProgressValue($progressValue)->first();

        //check approval list with value progress static
        $approvalList = DB::select("CALL `db_docapp`.SP_GetApprovalByDeptLevel(?, ?)", [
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


        $progressValue = $beritaAcara->ProgressValue / $curs->Value;

        $checkApprovalList = MasterMatrixApproval::getByProgressValue($progressValue)->first();


        //check approval list with value progress static
        $approvalList = DB::select("CALL `db_docapp`.SP_GetApprovalByDeptLevel(?, ?)", [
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
        }
    }

    private function processNextApproval($nextApproval, $project, $beritaAcara, $baAppWfs)
    {
        Log::info('processNextApproval started', [
            'next_approval_id' => $nextApproval->id,
            'approval_level' => $nextApproval->ApprovalLevel,
            'approver' => $nextApproval->Approver,
            'berita_acara_id' => $beritaAcara->id,
            'ba_app_id' => $baAppWfs->ba_app_id
        ]);

        $startDate = Carbon::now()->format('Y-m-d H:i:s');

        $nextApprovals = BaAppWf::find($nextApproval->id);

        $checkApprovalList = MasterMatrixApproval::getByProgressValue(100000)->first();

        //check approval list with value progress static
        $approvalList = DB::select("CALL `db_docapp`.SP_GetApprovalByDeptLevel(?, ?)", [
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
        // $url = 'https://example.com/power-automate-flow';
        // $url = 'https://example.com/power-automate-flow';

        Log::info('Sending approval notification', [
            'next_approval_id' => $nextApprovals->id,
            'approval_level' => $nextApprovals->ApprovalLevel,
            'approver' => $data['Approver'],
            'title' => $data['Title'],
            'wf_id' => $data['WfId'],
            'approval_id' => $data['ApprovalId']
        ]);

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

        $formattedIDR = number_format($beritaAcara->ProgressValue, 0, ',', '.');
        $nilaiTagihan = $formattedIDR;
        $terbilangNilaiTagihan = convertIDRToWords(convertToInteger($nilaiTagihan));

        $formattedIDR2 = number_format($project->ProjectValue, 0, ',', '.');
        $nilaiPekerjaan = $formattedIDR2;
        $terbilangNilaPekerjaan = convertIDRToWords(convertToInteger($nilaiPekerjaan));

        // Construct the message body for the approval notification
        $message = "Mohon dapat dilakukan proses persetujuan {$beritaAcara->BAType} atas:\n\n" .
            "Nama Pekerjaan: {$project->ProjectName}\n" .
            "Nilai Pekerjaan: Rp {$nilaiPekerjaan} ({$terbilangNilaPekerjaan})\n" .
            "Progres: {$beritaAcara->WorkProgressPercent} %\n" .
            "Nilai Tagihan: Rp {$nilaiTagihan} ({$terbilangNilaiTagihan})\n" .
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
        $VendorName = $project->vendor->VendorName;
        $baType = $beritaAcara->BAType;
        $DocNum = $beritaAcara->DocNum;
        $PONum = $project->getConcatenatedPONums();

        // dd($PONum);

        $modifiedString = str_replace('/', '', $beritaAcara->DocNum);
        //attachment
        $attacment = Attachment::where('berita_acara_id', $beritaAcara->id)->where('AttchName', 'like', '%' .  $modifiedString . '_AllAttachment.pdf' . '%')->first();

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
            'AttchmentPath' => '/AppDigDat/' . $baApp->AttachmentPath . '/' . $baApp->AttachmentName,
            'Attchment1Name' => $attacment->AttchName,
            'Approver' => $nextApprovals->Approver,
            'UrlCallback' => 'https://smartbast.example.com/api/updateWfs',
            'CreatedBy' => $project->vendor->EmailPIC,
            'DayLimit' => 3,
            'DayLimitP1Notif' => $dayLimitP1Notif,
            'DayLimitP2Notif' => $dayLimitP2Notif,
            'DayLimitP3Notif' => $dayLimitP3Notif,
            'LastApproval' => false,
            'Key' => '!234$',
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
        $namaPerusahaan = $project->vendor->VendorName;


        $formattedIDR = number_format($beritaAcara->ProgressValue, 0, ',', '.');
        $nilaiTagihan = $formattedIDR;
        $terbilangNilaiTagihan = convertIDRToWords(convertToInteger($nilaiTagihan));

        $formattedIDR2 = number_format($project->ProjectValue, 0, ',', '.');
        $nilaiPekerjaan = $formattedIDR2;
        $terbilangNilaiPekerjaan = convertIDRToWords(convertToInteger($nilaiPekerjaan));


        //title
        $VendorName = $project->vendor->VendorName;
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
                    <td>Rp {nilai_pekerjaan} (' . $terbilangNilaiPekerjaan . ')</td>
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
                    <td>Rp {nilai_tagihan} (' . $terbilangNilaiTagihan . ')</td>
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

        // $url = 'https://example.com/power-automate-flow';
        // $url = 'https://example.com/power-automate-flow';
$url = setting('power_automate_email');
        $msgBody = View::make('email.notif', [
            'project' => $project,
            'beritaAcara' => $beritaAcara,
            'baAppWfs' => $baAppWfs
        ])->render();

         $groupCC = [
            $project->vendor->Email,
            $baAppWfs[0]->Approver
        ];

        $sendCC = implode(';', $groupCC);

        // Send the approval notification
        $data = [
            'Title' => 'BAST ' . strtoupper($project->ProjectName) . ' - ' . strtoupper($modifiedString),
            'AttchmentPath' => $folderPath,
            'AttchmentName' => $filename,
            'MsgBody' => $msgBody,
            'SendTo' => $baAppWfs[1]->Approver,
            'SendCC' => $sendCC,
            'Key' => '!234$', // Key for security
        ];

        // dd($data);
        $response = Http::post($url, $data);
    }


    private function uploadFile($beritaAcara)
    {

         $matchedProjectPOs = collect();
        $totalMatchedValue = 0;

        // Fetch the project with related data
        $project = Project::with('projectPos')->where('id', $beritaAcara->project_id)->first();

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

        if ($beritaAcara->BAType == 'BAST') {
            if ($beritaAcara->BAType == 'BAST' && $project->WithRetency == 1) {
                $retency = $project->PercentRetency;
            } else {
                $retency = 0;
            }
            $beritaAcara['WorkProgressPercentWithRetency'] = $beritaAcara->WorkProgressPercent - $retency;
            $beritaAcara['kumulatifProgress'] = $beritaAcara->WorkProgressPercent;
            $beritaAcara['nilaiTagihanWithRetency'] = number_format(($project->ProjectValue * ($beritaAcara->WorkProgressPercent - $retency)) / 100, 0, ',', '.');
            $beritaAcara['terbilangNilaiTagihanWithRetency'] = convertIDRToWords(convertToInteger(($project->ProjectValue * ($beritaAcara->WorkProgressPercent - $retency)) / 100));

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
            $project['terbilangTotalValuePO'] = convertIDRToWords(convertToInteger($nilaiPerkiraan));
            $percentageKumulatif = $totalMatchedValue > 0
                ? ($totalProgressValue / $totalMatchedValue) * 100
                : 0;

        }

          $isActiveAdjustment = $beritaAcara->isAdjusmentActive;
        $adjusment = $beritaAcara->adjusment;
        $adjustmentMode = $beritaAcara->adjustmentMode;

          if ($isActiveAdjustment == 1) {
            // Format values and convert to words
            $formattedIDR = number_format($beritaAcara->NilaiTagihan, 0, ',', '.');
            $nilaiTagihan = $formattedIDR;
            $terbilangNilaiTagihan = convertIDRToWords(convertToInteger($nilaiTagihan));

            $beritaAcara['nilaiTagihan'] = $nilaiTagihan;
            $beritaAcara['terbilangNilaiTagihan'] = $terbilangNilaiTagihan;

            $formattedIDR2 = number_format($totalMatchedValue ?? 0, 0, ',', '.');
            $nilaiPekerjaan = $formattedIDR2;
            $terbilangNilaPekerjaan = convertIDRToWords(convertToInteger($nilaiPekerjaan));

            // Add formatted values to project and beritaAcara
            $project['nilaiPekerjaan'] = $nilaiPekerjaan;
            $project['terbilangNilaPekerjaan'] = $terbilangNilaPekerjaan;

            // $formattedIDR3 = number_format($beritaAcara->NilaiTagihan, 0, ',', '.');
            // $nilaiTagihan1 = $formattedIDR3;
            // $terbilangNilaiTagihan1 = convertIDRToWords(convertToInteger($nilaiTagihan1));

            $TotalPotonganUangMuka = $beritaAcara->NilaiTagihan * ($beritaAcara->PotonganUangMuka / 100);

            $beritaAcara['TotalPotonganUangMuka'] = number_format($TotalPotonganUangMuka, 0, ',', '.');
            $beritaAcara['terbilangTotalPotonganUangMuka'] = convertIDRToWords(convertToInteger($TotalPotonganUangMuka));

            if ($project->WithPotongDiakhir == 1 || $project->WithPotongProposional == 1) {

                $TotalPotonganRetensi = $beritaAcara->NilaiTagihan * ($beritaAcara->PotonganRetensi / 100);
                $formattedIDR5 = number_format($TotalPotonganRetensi, 0, ',', '.');
                $terbilangTotalPotonganRetensi = convertIDRToWords(convertToInteger($formattedIDR5));
                $beritaAcara['TotalPotonganRetensi'] = $formattedIDR5;
                $beritaAcara['terbilangTotalPotonganRetensi'] = $terbilangTotalPotonganRetensi;
            }

            $nilaiTagihan1 = $beritaAcara->NilaiTagihan - $TotalPotonganUangMuka - $TotalPotonganRetensi;

            $formattedIDR3 = number_format($nilaiTagihan1 ?? 0, 0, ',', '.');
            $beritaAcara['NilaiTagihan'] = $formattedIDR3;
            $terbilangNilaiTagihan1 = convertIDRToWords(convertToInteger($nilaiTagihan1));
            $beritaAcara['terbilangNilaiTagihan1'] = $terbilangNilaiTagihan1;
        } else {
            // Format values and convert to words
            $formattedIDR = number_format($beritaAcara->ProgressValue, 0, ',', '.');
            $nilaiTagihan = $formattedIDR;
            $terbilangNilaiTagihan = convertIDRToWords(convertToInteger($nilaiTagihan));

            $formattedIDR2 = number_format($totalMatchedValue ?? 0, 0, ',', '.');
            $nilaiPekerjaan = $formattedIDR2;
            $terbilangNilaPekerjaan = convertIDRToWords(convertToInteger($nilaiPekerjaan));

            // Add formatted values to project and beritaAcara
            $project['nilaiPekerjaan'] = $nilaiPekerjaan;
            $project['terbilangNilaPekerjaan'] = $terbilangNilaPekerjaan;

            $beritaAcara['nilaiTagihan'] = $nilaiTagihan;
            $beritaAcara['terbilangNilaiTagihan'] = $terbilangNilaiTagihan;

            $formattedIDR3 = number_format($beritaAcara->NilaiTagihan, 0, ',', '.');
            $nilaiTagihan1 = $formattedIDR3;
            $terbilangNilaiTagihan1 = convertIDRToWords(convertToInteger($nilaiTagihan1));

            $TotalPotonganUangMuka = $beritaAcara->NilaiTagihan * ($beritaAcara->PotonganUangMuka / 100);

            // dd($TotalPotonganUangMuka);
            $beritaAcara['TotalPotonganUangMuka'] = number_format($TotalPotonganUangMuka, 0, ',', '.');
            $beritaAcara['terbilangTotalPotonganUangMuka'] = convertIDRToWords(convertToInteger($TotalPotonganUangMuka));

            if ($project->WithPotongDiakhir == 1 || $project->WithPotongProposional == 1) {

                $TotalPotonganRetensi = $beritaAcara->NilaiTagihan * ($beritaAcara->PotonganRetensi / 100);
                $formattedIDR5 = number_format($TotalPotonganRetensi, 0, ',', '.');
                $terbilangTotalPotonganRetensi = convertIDRToWords(convertToInteger($formattedIDR5));
                $beritaAcara['TotalPotonganRetensi'] = $formattedIDR5;
                $beritaAcara['terbilangTotalPotonganRetensi'] = $terbilangTotalPotonganRetensi;
            }

            $beritaAcara['NilaiTagihan'] = $nilaiTagihan1;
            $beritaAcara['terbilangNilaiTagihan1'] = $terbilangNilaiTagihan1;
        }



        // dd($project);




        // Initialize the template variable
  $modifiedString = str_replace('/', '', $beritaAcara->DocNum);
        // Determine the PDF template based on ContractSign and BAType
        if ($project->ContractSign == 1) {
            if ($beritaAcara->BAType == 'BAPP') {

                // Generate the PDF
                $pdf = Pdf::loadView('pdf.withcontract.bapp', [
                    'project' => $project,
                    'beritaAcara' => $beritaAcara,
                    'percentageKumulatif' => $percentageKumulatif,
                    'baApps' => $baApps,
                    'baAppWfs' => $baAppWfs,
                    'poNumsString' => $poNumsString,
                ]);

                // Output PDF content
                $pdfContent = $pdf->output();
                $filename = 'BAPPBAST - ' . strtoupper($modifiedString) . '_FullApprove.pdf';
                $filePath = 'pdf/' . $beritaAcara->id . '/' . $filename;

                // Save PDF to storage
                Storage::disk('public')->put($filePath, $pdfContent);

                $path = storage_path('app/public/pdf/' . $beritaAcara->id . '/' . $filename);
                 $url = setting('power_automate_upload_file_sharepoint');
                // $url = 'https://example.com/power-automate-flow';

                $apiKey = setting('api_key_upload_file_sharepoint');

                $folderPath = 'ApprovalDoc/BAPPBAST/' . date('y') . '/' . $project->VendorId . $project->Abbreviation . '/' . str_replace('/', '', $beritaAcara->DocNum);

                $response = Http::attach(
                    'fileContent',
                    file_get_contents($path),
                    $filename
                )->post($url, [
                    'apiKey' => $apiKey,
                    'fileName' => $filename,
                    'folderPath' => $folderPath,
                ]);

                if ($response->successful()) {
                    $attachment = Attachment::updateOrCreate(
                        [
                            'berita_acara_id' => $beritaAcara->id,
                            'NameType' => 'FullApprove',
                        ],
                        [
                            'SizeKB' => $response->json('FileSize'), // Calculate size in KB
                            'AttchName' => $filename,
                            'UrlPath' => $response->json('SpUrl') ?? '', // Assuming 'SpUrl' is part of the response
                            'CreatedBy' => 'SYS',
                        ]
                    );

                    if ($attachment) {
                        $this->sendNotificationLastApprovalToVendor($beritaAcara, $folderPath, $baAppWfs);
                        Storage::disk('public')->deleteDirectory($filePath);
                    }
                }
            } elseif ($beritaAcara->BAType == 'BAST') {

                // Generate the PDF
                $pdf = Pdf::loadView('pdf.withcontract.bast', [
                    'project' => $project,
                    'beritaAcara' => $beritaAcara,
                    'percentageKumulatif' => $percentageKumulatif,
                    'baApps' => $baApps,
                    'baAppWfs' => $baAppWfs,
                    'poNumsString' => $poNumsString,
                ]);

                // Output PDF content
                $pdfContent = $pdf->output();
                $filename = 'BAPPBAST - ' . strtoupper($modifiedString) . '_FullApprove.pdf';
                $filePath = 'pdf/' . $beritaAcara->id . '/' . $filename;

                // Save PDF to storage
                Storage::disk('public')->put($filePath, $pdfContent);

                $path = storage_path('app/public/pdf/' . $beritaAcara->id . '/' . $filename);
                 $url = setting('power_automate_upload_file_sharepoint');
                // $url = 'https://example.com/power-automate-flow';

                $apiKey = setting('api_key_upload_file_sharepoint');

                $folderPath = 'ApprovalDoc/BAPPBAST/' . date('y') . '/' . $project->VendorId . $project->Abbreviation . '/' . str_replace('/', '', $beritaAcara->DocNum);

                $response = Http::attach(
                    'fileContent',
                    file_get_contents($path),
                    $filename
                )->post($url, [
                    'apiKey' => $apiKey,
                    'fileName' => $filename,
                    'folderPath' => $folderPath,
                ]);

                if ($response->successful()) {
                    $attachment = Attachment::updateOrCreate(
                        [
                            'berita_acara_id' => $beritaAcara->id,
                            'NameType' => 'FullApprove',
                        ],
                        [
                            'SizeKB' => $response->json('FileSize'), // Calculate size in KB
                            'AttchName' => $filename,
                            'UrlPath' => $response->json('SpUrl') ?? '', // Assuming 'SpUrl' is part of the response
                            'CreatedBy' => 'SYS',
                        ]
                    );

                    if ($attachment) {
                        $this->sendNotificationLastApprovalToVendor($beritaAcara, $folderPath, $baAppWfs);
                        Storage::disk('public')->deleteDirectory($filePath);
                    }
                }
            }
        } else {
            if ($beritaAcara->BAType == 'BAPP') {


                // Generate PDF
                $pdf = Pdf::loadView('pdf.withoutcontract.bapp', [
                    'project' => $project,
                    'beritaAcara' => $beritaAcara,
                    'percentageKumulatif' => $percentageKumulatif,
                    'baApps' => $baApps,
                    'baAppWfs' => $baAppWfs,
                    'poNumsString' => $poNumsString,
                ]);
                // dd($project);

                // Output PDF content
                $pdfContent = $pdf->output();
                $filename = 'BAPPBAST - ' . strtoupper($modifiedString) . '_FullApprove.pdf';
                $filePath = 'pdf/' . $beritaAcara->id . '/' . $filename;

                // Save PDF to storage
                Storage::disk('public')->put($filePath, $pdfContent);

                $path = storage_path('app/public/pdf/' . $beritaAcara->id . '/' . $filename);
                 $url = setting('power_automate_upload_file_sharepoint');
                // $url = 'https://example.com/power-automate-flow';

                $apiKey = setting('api_key_upload_file_sharepoint');

                $folderPath = 'ApprovalDoc/BAPPBAST/' . date('y') . '/' . $project->VendorId . $project->Abbreviation . '/' . str_replace('/', '', $beritaAcara->DocNum);

                $response = Http::attach(
                    'fileContent',
                    file_get_contents($path),
                    $filename
                )->post($url, [
                    'apiKey' => $apiKey,
                    'fileName' => $filename,
                    'folderPath' => $folderPath,
                ]);

                if ($response->successful()) {
                    $attachment = Attachment::updateOrCreate(
                        [
                            'berita_acara_id' => $beritaAcara->id,
                            'NameType' => 'FullApprove',
                        ],
                        [
                            'SizeKB' => $response->json('FileSize'), // Calculate size in KB
                            'AttchName' => $filename,
                            'UrlPath' => $response->json('SpUrl') ?? '', // Assuming 'SpUrl' is part of the response
                            'CreatedBy' => 'SYS',
                        ]
                    );

                    if ($attachment) {
                        $this->sendNotificationLastApprovalToVendor($beritaAcara, $folderPath, $baAppWfs);
                        Storage::disk('public')->deleteDirectory($filePath);
                    }
                }
            } elseif ($beritaAcara->BAType == 'BAST') {

                // Generate the PDF
                $pdf = Pdf::loadView('pdf.withoutcontract.bast', [
                    'project' => $project,
                    'beritaAcara' => $beritaAcara,
                    'percentageKumulatif' => $percentageKumulatif,
                    'baApps' => $baApps,
                    'baAppWfs' => $baAppWfs,
                    'poNumsString' => $poNumsString,
                ]);

                // Output PDF content
                $pdfContent = $pdf->output();
                $filename = 'BAPPBAST - ' . strtoupper($modifiedString) . '_FullApprove.pdf';
                $filePath = 'pdf/' . $beritaAcara->id . '/' . $filename;

                // Save PDF to storage
                Storage::disk('public')->put($filePath, $pdfContent);

                $path = storage_path('app/public/pdf/' . $beritaAcara->id . '/' . $filename);
                 $url = setting('power_automate_upload_file_sharepoint');
                // $url = 'https://example.com/power-automate-flow';

                $apiKey = setting('api_key_upload_file_sharepoint');

                $folderPath = 'ApprovalDoc/BAPPBAST/' . date('y') . '/' . $project->VendorId . $project->Abbreviation . '/' . str_replace('/', '', $beritaAcara->DocNum);

                $response = Http::attach(
                    'fileContent',
                    file_get_contents($path),
                    $filename
                )->post($url, [
                    'apiKey' => $apiKey,
                    'fileName' => $filename,
                    'folderPath' => $folderPath,
                ]);

                if ($response->successful()) {
                    $attachment = Attachment::updateOrCreate(
                        [
                            'berita_acara_id' => $beritaAcara->id,
                            'NameType' => 'FullApprove',
                        ],
                        [
                            'SizeKB' => $response->json('FileSize'), // Calculate size in KB
                            'AttchName' => $filename,
                            'UrlPath' => $response->json('SpUrl') ?? '', // Assuming 'SpUrl' is part of the response
                            'CreatedBy' => 'SYS',
                        ]
                    );

                    if ($attachment) {
                        $this->sendNotificationLastApprovalToVendor($beritaAcara, $folderPath, $baAppWfs);
                        Storage::disk('public')->deleteDirectory($filePath);
                    }
                }
            }
        }
    }
}
