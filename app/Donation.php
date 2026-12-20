<?php

namespace App;

use Illuminate\Support\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class Donation extends Model
{
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function receivers(): BelongsToMany
    {
        return $this->belongsToMany(Receiver::class)->orderBy('donation_receiver.updated_at', 'desc')->withPivot(['id', 'receiver_id', 'donation_id', 'operator_id', 'updated_at', 'notes', 'status']);
    }

    public function call(): BelongsTo
    {
        return $this->belongsTo(Call::class);
    }

    public function baseImagePath()
    {
        return currentInstance() . '/' . $this->id . '_';
    }

    /*
        Il numero di immagini relative alla donazioni.
        Possono essere accedute all'URL /donazione/image/$id_donazione/$indice
        (dove $indice va da 1 a N)
    */
    public function imagesNum()
    {
        $index = 1;
        $base_path = $this->baseImagePath();

        while(Storage::disk('images')->exists($base_path . $index)) {
            $index++;
        }

        return $index - 1;
    }

    public function imageUrl($index)
    {
        if ($this->type == 'service') {
            return url('images/tempo.svg');
        }
        else {
            $base_path = $this->baseImagePath();
            return Storage::disk('images')->url($base_path . $index);
        }
    }

    public function receivingInstitutes()
    {
        $ret = new Collection();

        foreach($this->receivers as $receiver) {
            $operator = User::with('institutes')->find($receiver->pivot->operator_id);
            if ($operator) {
                foreach($operator->institutes as $institute) {
                    $ret->push($institute);
                }
            }
        }

        return $ret;
    }

    public function getHumanAreaAttribute()
    {
        $areas = self::areas();
        return $areas[$this->area] ?? 'Zona non definita';
    }

    public function getSizeHeightAttribute()
    {
        $size = json_decode($this->size);
        if (is_null($size)) {
            return $this->size;
        }
        else {
            return $size->x;
        }
    }

    public function getSizeWidthAttribute()
    {
        $size = json_decode($this->size);
        if (is_null($size)) {
            return '';
        }
        else {
            return $size->y;
        }
    }

    public function getSizeDeepAttribute()
    {
        $size = json_decode($this->size);
        if (is_null($size)) {
            return '';
        }
        else {
            return $size->z;
        }
    }

    public function userCanView($user)
    {
        if (!is_null($user)) {
            if (env('HAS_PUBLIC_OP', false)) {
                if ($this->type == 'service') {
                    return true;
                }
            }

            if ($user->role == 'admin' || $user->role == 'operator') {
                return true;
            }

            if (env('HAS_PUBLIC_OP', false) && $user->role == 'student') {
                return true;
            }
        }

        return false;
    }

	public function printableAddress()
	{
		return sprintf('%s %s, %s', $this->name, $this->surname, $this->address);
	}

    public static function statuses()
    {
        return [
            'pending' => 'In attesa',
            'voided' => 'Annullato',
            'assigned' => 'Assegnato',
            'expiring' => 'In Scadenza',
            'expired' => 'Scaduto',
            'dropped' => 'Abbandonato',
        ];
    }

    public function statusBadge()
    {
        switch($this->status) {
            case 'pending':
                $color = 'success';
                break;
            case 'voided':
                $color = 'info';
                break;
            case 'assigned':
                $color = 'info';
                break;
            case 'expiring':
                $color = 'warning';
                break;
            case 'expired':
                $color = 'danger';
                break;
            case 'dropped':
                $color = 'danger';
                break;
        }

        return sprintf('<span class="badge text-bg-%s">%s</span>', $color, $this->printableStatus());
    }

    public function printableStatus()
    {
        $statuses = self::statuses();
        return $statuses[$this->status] ?? '???';
    }

    public function getAssignationDateAttribute()
    {
        $rec = $this->receivers->first();
        if ($rec) {
            return $rec->pivot->updated_at;
        }
        else {
            return null;
        }
    }

	public function printableContacts()
	{
		return sprintf('%s %s', $this->phone, $this->email);
	}

    static public function declineReasons()
    {
        return [
            'not-available' => (object) [
                'text' => 'Non più disponibile',
                'penalty' => 3
            ],
            'not-matching' => (object) [
                'text' => 'Non conforme alla descrizione',
                'penalty' => 2
            ],
            'user-deleted' => (object) [
                'text' => 'Rimossa dall\'utente',
                'penalty' => 0
            ],
        ];
    }

    public function renewable()
    {
        return in_array($this->status, ['expiring', 'expired', 'dropped']);
    }

    public function renew()
    {
        $this->status = 'pending';
        $this->save();
    }

    public function renewToken()
    {
        return urlencode(base64_encode(sprintf('%d-%d', $this->id, $this->user->id)));
    }

    public static function areas()
    {
        $current_instance = Config::getConf('instance_city');
        $ret = [];

        switch($current_instance) {
            case 'Torino':
                for ($i = 1; $i < 9; $i++) {
                    $key = sprintf('circ%d', $i);
                    $ret[$key] = sprintf('Torino / Circoscrizione %d', $i);
                }

                $ret['other'] = 'Altro';
                break;

            case 'Milano':
                for ($i = 1; $i < 9; $i++) {
                    $key = sprintf('municipio%d', $i);
                    $ret[$key] = sprintf('Milano / Municipio %d', $i);
                }

                $ret['other'] = 'Altro';
                break;

            case 'Trentino':
                $ret["COMUNITA' TERRITORIALE DELLA VAL DI FIEMME"] = "COMUNITA' TERRITORIALE DELLA VAL DI FIEMME";
                $ret["COMUNITA' DI PRIMIERO"] = "COMUNITA' DI PRIMIERO";
                $ret["COMUNITA' VALSUGANA E TESINO"] = "COMUNITA' VALSUGANA E TESINO";
                $ret["COMUNITA' ALTA VALSUGANA E BERSNTOL"] = "COMUNITA' ALTA VALSUGANA E BERSNTOL";
                $ret["COMUNITA' DELLA VALLE DI CEMBRA"] = "COMUNITA' DELLA VALLE DI CEMBRA";
                $ret["COMUNITA' DELLA VAL DI NON"] = "COMUNITA' DELLA VAL DI NON";
                $ret["COMUNITA' DELLA VALLE DI SOLE"] = "COMUNITA' DELLA VALLE DI SOLE";
                $ret["COMUNITA' DELLE GIUDICARIE"] = "COMUNITA' DELLE GIUDICARIE";
                $ret["COMUNITA' ALTO GARDA E LEDRO"] = "COMUNITA' ALTO GARDA E LEDRO";
                $ret["COMUNITA' DELLA VALLAGARINA"] = "COMUNITA' DELLA VALLAGARINA";
                $ret["COMUN GENERAL DE FASCIA"] = "COMUN GENERAL DE FASCIA";
                $ret["MAGNIFICA COMUNITA' DEGLI ALTIPIANI CIMBRI"] = "MAGNIFICA COMUNITA' DEGLI ALTIPIANI CIMBRI";
                $ret["COMUNITA' ROTALIANA - KONIGSBERG"] = "COMUNITA' ROTALIANA - KONIGSBERG";
                $ret["COMUNITA' DELLA PAGANELLA"] = "COMUNITA' DELLA PAGANELLA";
                $ret["COMUNITA' DELLA VALLE DEI LAGHI"] = "COMUNITA' DELLA VALLE DEI LAGHI";
                $ret["TRENTO"] = "TRENTO";
                $ret["ROVERETO"] = "ROVERETO";
                $ret['other'] = 'Altro';
                break;

            default:
                $ret['other'] = 'Altro';
                break;
        }

        return $ret;
    }
}
