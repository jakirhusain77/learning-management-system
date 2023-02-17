<?php

namespace Modules\Class\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Modules\Class\Entities\ClassParticipants;
use Modules\Class\Entities\ZoomUsers;

class ClassOccurranceDateResource extends JsonResource
{
    /**
     * @param Request $request
     * @return array
     */
    public function toArray($request)
    {
        date_default_timezone_set('Asia/Kolkata');
        return [
            $this->merge(
                Arr::only(parent::toArray($request), [
                    'id',
                    'class_start',
                    'class_end',
                    'csat_link'
                ])
            ),
            'server_time' => date('Y-m-d H:i:s'),
            'class_status' =>
                $this->classes->status == 0
                    ? 'Cancelled'
                    : ($this->class_end < date('Y-m-d H:i:s')
                        ? 'Completed'
                        : 'Active'),
            'attended' => $this->attended_participants,
            'absent' => $this->absent_participants,
            'pending' => $this->pending_participants,
            'yahoo_link' => $this->makeYahooLink(
                $this->classes,
                $this->class_start,
                $this->class_end
            ),
            'google_link' => $this->makeGoogleLink(
                $this->classes,
                $this->class_start,
                $this->class_end
            ),
            'outlook_link' => $this->makeOutlookLink(
                $this->classes,
                $this->class_start,
                $this->class_end
            ),
            'class_details' => ClassResource::make($this->classes)
        ];
    }

    private function makeYahooLink($class, $class_start, $class_end)
    {
        $meetStart = $class_start;
        $zg_sdate = date('Ymd', strtotime($meetStart));
        $zg_stime = date('Hi00', strtotime($meetStart));

        $meetEnd = $class_end;
        $zg_edate = date('Ymd', strtotime($meetEnd));
        $zg_etime = date('Hi00', strtotime($meetEnd));

        return 'https://calendar.yahoo.com/?v=60&title=' .
            urlencode($class->class_name) .
            '&st=' .
            $zg_sdate .
            'T' .
            $zg_stime .
            '&et=' .
            $zg_edate .
            'T' .
            $zg_etime .
            '&desc=' .
            urlencode($this->makeDetails($class)) .
            '&in_loc=' .
            $class->zoom_join_url .
            '';
    }

    private function makeDetails($class)
    {
        $zoom_user_data = ZoomUsers::query()
            ->where('id', $class->zoom_account)
            ->first(['first_name', 'last_name', 'email']);
        if (!empty($zoom_user_data)) {
            $fullname =
                $zoom_user_data['first_name'] .
                ' ' .
                $zoom_user_data['last_name'];
            $invitation_body =
                '<p>' .
                $fullname .
                " is inviting you to a scheduled Zoom meeting.<p>

                    <p>Join Zoom Meeting<br>
                    <a href='" .
                $class->zoom_join_url .
                "' >" .
                $class->zoom_join_url .
                "</a></p>

                    <p>Meeting ID: " .
                $class->zoom_id .
                "<br>
                    Passcode: " .
                $class->zoom_password .
                '</p>';
            return $invitation_body;
        }
    }

    private function makeGoogleLink($class, $class_start, $class_end)
    {
        $experts = $hosts = '';

        $meetStart = $class_start;
        $zg_sdate = date('Ymd', strtotime($meetStart));
        $zg_stime = date('Hi00', strtotime($meetStart));

        $meetEnd = $class_end;
        $zg_edate = date('Ymd', strtotime($meetEnd));
        $zg_etime = date('Hi00', strtotime($meetEnd));

        $experts_data = $class
            ->classExpert()
            ->get('expert_email')
            ->toArray();

        foreach ($experts_data as $val) {
            $experts .= $val['expert_email'] . ',';
        }
        $experts = substr($experts, 0, -1);

        $hosts_data = $class
            ->classHost()
            ->get('host_email')
            ->toArray();

        foreach ($hosts_data as $val) {
            $hosts .= $val['host_email'] . ',';
        }
        $hosts = substr($hosts, 0, -1);

        return $hrefg =
            'https://www.google.com/calendar/render?action=TEMPLATE&text=' .
            urlencode($class->class_name) .
            '&dates=' .
            $zg_sdate .
            'T' .
            $zg_stime .
            '/' .
            $zg_edate .
            'T' .
            $zg_etime .
            ' &ctz=Asia/Kolkata&details=' .
            urlencode($this->makeDetails($class)) .
            '&location=' .
            $class->zoom_join_url .
            '&add=' .
            $experts .
            ',' .
            $hosts .
            '&sf=true&output=xml';
    }

    private function makeOutlookLink($class, $class_start, $class_end)
    {
        $meetStart = $class_start;
        $zg_sdate = date('Ymd', strtotime($meetStart));
        $zg_stime = date('Hi00', strtotime($meetStart));

        $meetEnd = $class_end;
        $zg_edate = date('Ymd', strtotime($meetEnd));
        $zg_etime = date('Hi00', strtotime($meetEnd));

        return 'https://outlook.live.com/owa/?path=/calendar/action/compose&rru=addevent&startdt=' .
            $zg_sdate .
            'T' .
            $zg_stime .
            '&enddt=' .
            $zg_edate .
            'T' .
            $zg_etime .
            '&subject=' .
            urlencode($class->class_name) .
            '&body=' .
            urlencode($this->makeDetails($class)) .
            '&location=' .
            $class->zoom_join_url .
            '';
    }
}
