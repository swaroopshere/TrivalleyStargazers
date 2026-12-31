<?php
/** Normalize the anonymous Groups.io calendar feed, retaining occurrence identities. */
function parseGroupsPublicCalendarData(array $entries): array {
    $published=[];
    foreach($entries as $entry) {
        $title=html_entity_decode(strip_tags((string)($entry['title']??'')),ENT_QUOTES,'UTF-8');
        $description=html_entity_decode(strip_tags((string)($entry['description']??'')),ENT_QUOTES,'UTF-8');
        if(!empty($entry['is_canceled'])||!empty($entry['is_private'])||!empty($entry['is_member_only'])
            ||preg_match('/\bboard\b|members?[ -]+only|tesla vintner/i',$title)
            ||preg_match('/members?[ -]+only/i',$description))continue;
        if(!$title||empty($entry['start'])||empty($entry['id']))continue;
        try{$start=new DateTimeImmutable($entry['start'],new DateTimeZone('America/Los_Angeles'));}catch(Exception $e){continue;}
        $utc=$start->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s.v\Z');
        if(preg_match('/club meeting/i',$title))$description='Club meetings are open to members and guests. See the calendar for current attendance and Zoom access details.';
        $published[]=['id'=>'groupsio-public-'.hash('sha256',$entry['id'].'|'.$utc),'startDate'=>$entry['start'],
            'title'=>$title,'description'=>$description,'location'=>$entry['location']??''];
    }
    return parsePublishedCalendarData(['events'=>$published]);
}

/** Normalize the published calendar JSON and the older flat event format. */
function parsePublishedCalendarData(array $data): array {
    $entries=$data['events'] ?? $data;
    if (!is_array($entries)) return [];
    $events=[];
    foreach ($entries as $entry) {
        if (!is_array($entry) || empty($entry['title'])) continue;
        $title=(string)$entry['title'];
        $description=html_entity_decode(strip_tags((string)($entry['description'] ?? '')),ENT_QUOTES,'UTF-8');
        if (!empty($entry['is_private']) || !empty($entry['is_member_only']) || !empty($entry['is_canceled'])
            || preg_match('/member|board meeting|tesla vintner/i',$title)
            || preg_match('/members?[ -]only/i',$description)) continue;
        $raw=$entry['startDate'] ?? (($entry['date'] ?? '').' '.($entry['time'] ?? '00:00'));
        try { $date=new DateTimeImmutable($raw,new DateTimeZone('America/Los_Angeles')); }
        catch (Exception $e) { continue; }
        $date=$date->setTimezone(new DateTimeZone('America/Los_Angeles'));
        if (!preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}/',$raw)) continue;
        $day=$date->format('Y-m-d');
        $identity=preg_match('/^groupsio-public-[a-f0-9]{64}$/',$entry['id'] ?? '') ? $entry['id'] : 'published-'.hash('sha256',$day.$title);
        $events[]=['event_id'=>$identity,'event_date'=>$day,
            'event_time'=>$date->format('H:i:s'),'title'=>$title,'description'=>$description,'location'=>$entry['location'] ?? ''];
    }
    return $events;
}
