<?php

namespace App\Http\Controllers\Api\V2;

use App\Models\Ticket;
use App\Models\TicketReply;
use Illuminate\Http\Request;

/**
 * Support tickets and notifications for the signed-in customer (the Blade
 * pages user/support_ticket/* and user/customer/notification).
 */
class SupportController extends Controller
{
    public function tickets()
    {
        $tickets = Ticket::where('user_id', auth()->id())->latest()->paginate(10);

        return response()->json([
            'data' => $tickets->getCollection()->map(fn ($ticket) => $this->ticketSummary($ticket)),
            'meta' => [
                'current_page' => $tickets->currentPage(),
                'last_page' => $tickets->lastPage(),
                'total' => $tickets->total(),
            ],
            'success' => true,
            'status' => 200,
        ]);
    }

    public function createTicket(Request $request)
    {
        $request->validate([
            'subject' => 'required|string|max:255',
            'details' => 'required|string|max:10000',
        ]);

        $latest = Ticket::latest()->first();
        $ticket = new Ticket;
        $ticket->code = max(100000, $latest ? $latest->code + 1 : 0) . date('s');
        $ticket->user_id = auth()->id();
        $ticket->subject = $request->subject;
        $ticket->details = $request->details;
        $ticket->save();

        return response()->json([
            'result' => true,
            'message' => translate('Ticket has been sent successfully'),
            'data' => $this->ticketSummary($ticket),
        ]);
    }

    public function ticket($id)
    {
        $ticket = Ticket::where('id', $id)->where('user_id', auth()->id())->first();

        if (!$ticket) {
            return $this->notFound('Ticket not found');
        }

        $ticket->client_viewed = 1;
        $ticket->save();

        return response()->json([
            'data' => $this->ticketSummary($ticket) + [
                'details' => $ticket->details,
                'replies' => $ticket->ticketreplies()->with('user')->get()->map(fn ($reply) => [
                    'id' => $reply->id,
                    'reply' => $reply->reply,
                    'from_me' => $reply->user_id == auth()->id(),
                    'user_name' => optional($reply->user)->name,
                    'date' => optional($reply->created_at)->format('d M Y, h:i A'),
                ]),
            ],
            'success' => true,
            'status' => 200,
        ]);
    }

    public function replyTicket(Request $request, $id)
    {
        $request->validate(['reply' => 'required|string|max:10000']);

        $ticket = Ticket::where('id', $id)->where('user_id', auth()->id())->first();

        if (!$ticket) {
            return $this->notFound('Ticket not found');
        }

        $reply = new TicketReply;
        $reply->ticket_id = $ticket->id;
        $reply->user_id = auth()->id();
        $reply->reply = $request->reply;
        $reply->save();

        // Same as the Blade reply: the ticket goes back to the admin's queue.
        $ticket->viewed = 0;
        $ticket->status = 'pending';
        $ticket->save();

        return response()->json(['result' => true, 'message' => translate('Reply has been sent successfully')]);
    }

    public function notifications()
    {
        $user = auth()->user();
        $notifications = $user->notifications()->paginate(15);
        $user->unreadNotifications->markAsRead();

        return response()->json([
            'data' => $notifications->getCollection()->map(function ($notification) {
                $data = $notification->data;

                return [
                    'id' => $notification->id,
                    'type' => class_basename($notification->type),
                    'order_id' => $data['order_id'] ?? null,
                    'order_code' => $data['order_code'] ?? null,
                    'status' => isset($data['status']) ? ucfirst(str_replace('_', ' ', $data['status'])) : null,
                    'read' => $notification->read_at !== null,
                    'date' => optional($notification->created_at)->format('F j Y, g:i a'),
                ];
            }),
            'meta' => [
                'current_page' => $notifications->currentPage(),
                'last_page' => $notifications->lastPage(),
                'total' => $notifications->total(),
            ],
            'success' => true,
            'status' => 200,
        ]);
    }

    private function ticketSummary($ticket)
    {
        return [
            'id' => $ticket->id,
            'code' => $ticket->code,
            'subject' => $ticket->subject,
            'status' => $ticket->status,
            'date' => optional($ticket->created_at)->format('d M Y'),
        ];
    }
}
