<?php

namespace App\Http\Controllers\Communication;

use App\Http\Controllers\Controller;
use App\Models\Message;
use Illuminate\Http\Request;

/** Boîte de notifications de chaque utilisateur. */
class NotificationController extends Controller
{
    public function index(Request $request)
    {
        return view('notifications.index', [
            'items' => $request->user()->inbox()->with('message.sender:id,first_name,last_name')->latest('id')->paginate(25),
        ]);
    }

    /** Ouverture d'une notification (depuis la cloche, le push ou l'email) : marquée lue, puis redirection. */
    public function show(Request $request, Message $message)
    {
        $item = $request->user()->inbox()->where('message_id', $message->id)->firstOrFail();
        if (! $item->read_at) {
            $item->update(['read_at' => now()]);
        }

        return $message->url && Message::isInternalUrl($message->url)
            ? redirect()->to($message->url)
            : redirect()->to(route('notifications.index').'#message-'.$message->id);
    }

    public function readAll(Request $request)
    {
        $request->user()->inbox()->whereNull('read_at')->update(['read_at' => now()]);

        return back()->with('status', 'Toutes les notifications sont marquées comme lues.');
    }
}
