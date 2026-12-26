@extends('includes_admin.mainlayout')
@section('content')
    @php
        $isPatientMessages = $isPatientMessages ?? false;
        $pageTitle = $pageTitle ?? trans('admin.complaints_box');
        $messageLabel = $isPatientMessages ? trans('admin.patient_message') : trans('admin.message');
        $canReply = $isPatientMessages
            ? auth()->user()->can('patient_messages.update')
            : auth()->user()->can('complaints.update');
        $canDelete = $isPatientMessages
            ? auth()->user()->can('patient_messages.delete')
            : auth()->user()->can('complaints.delete');
    @endphp

    <style>
        .messages-table {
            table-layout: fixed;
            width: 100%;
        }

        .messages-table th,
        .messages-table td {
            vertical-align: top;
        }

        .messages-table .message-text,
        .messages-table .reply-text {
            max-width: 380px;
            white-space: normal;
        }

        .message-preview {
            background: #f8fafc;
            border: 1px solid #e8edf5;
            border-radius: 8px;
            color: #3d4961;
            line-height: 1.7;
            max-height: 86px;
            overflow: hidden;
            padding: 10px 12px;
            position: relative;
            text-align: start;
            white-space: pre-line;
            word-break: break-word;
        }

        .message-preview.is-empty {
            background: #fff6f6;
            border-color: #ffd8d8;
            color: #e31b23;
            font-weight: 700;
            text-align: center;
        }

        .message-preview.long-text::after {
            background: linear-gradient(180deg, rgba(248, 250, 252, 0), #f8fafc);
            bottom: 0;
            content: "";
            height: 28px;
            left: 0;
            position: absolute;
            right: 0;
        }

        .message-media-list {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 8px;
        }

        .message-thumb {
            align-items: center;
            background: #fff;
            border: 1px solid #dfe7f3;
            border-radius: 8px;
            display: inline-flex;
            height: 64px;
            justify-content: center;
            overflow: hidden;
            width: 84px;
        }

        .message-thumb img {
            height: 100%;
            object-fit: cover;
            width: 100%;
        }

        .details-link {
            display: inline-flex;
            font-size: 13px;
            font-weight: 700;
            margin-top: 8px;
            padding: 0;
        }

        .message-details-block {
            background: #f8fafc;
            border: 1px solid #e8edf5;
            border-radius: 8px;
            margin-bottom: 16px;
            padding: 14px;
        }

        .message-details-block h6 {
            color: #2f3d5c;
            font-weight: 800;
            margin-bottom: 10px;
        }

        .message-details-content {
            color: #3d4961;
            line-height: 1.9;
            max-height: 360px;
            overflow: auto;
            white-space: pre-line;
            word-break: break-word;
        }

        .message-full-image {
            border: 1px solid #dfe7f3;
            border-radius: 8px;
            display: block;
            margin-top: 10px;
            max-height: 420px;
            max-width: 100%;
            object-fit: contain;
        }

        .messages-table .actions-cell {
            min-width: 185px;
            white-space: nowrap;
        }

        .reply-action-btn {
            min-width: 96px;
            padding: 10px 18px;
            font-size: 15px;
            font-weight: 700;
        }

        .delete-action-btn {
            padding: 10px 13px;
            font-size: 15px;
        }

        .messages-empty {
            align-items: center;
            display: flex;
            flex-direction: column;
            justify-content: center;
            min-height: 340px;
            padding: 48px 24px;
            text-align: center;
        }

        .messages-empty-visual {
            position: relative;
            margin-bottom: 22px;
        }

        .messages-empty-icon {
            align-items: center;
            background: linear-gradient(160deg, rgba(0, 158, 251, 0.14), rgba(0, 211, 199, 0.1));
            border: 1px solid rgba(0, 158, 251, 0.18);
            border-radius: 24px;
            color: #009efb;
            display: inline-flex;
            font-size: 30px;
            height: 88px;
            justify-content: center;
            width: 88px;
        }

        .messages-empty-dot {
            background: #00d3c7;
            border: 3px solid #fff;
            border-radius: 50%;
            height: 14px;
            position: absolute;
            right: -2px;
            top: -2px;
            width: 14px;
        }

        html[dir="rtl"] .messages-empty-dot {
            left: -2px;
            right: auto;
        }

        .messages-empty h4 {
            color: #1f2a44;
            font-size: 22px;
            font-weight: 800;
            margin-bottom: 8px;
        }

        .messages-empty p {
            color: #6b778c;
            font-size: 15px;
            line-height: 1.7;
            margin: 0 auto;
            max-width: 420px;
        }

        .messages-empty-meta {
            color: #94a3b8;
            font-size: 13px;
            font-weight: 600;
            letter-spacing: 0.02em;
            margin-top: 18px;
        }
    </style>

    <!-- Right sidebar Ends-->
    <div class="page-body">
        <div class="container-fluid">
            <div class="page-header">
                <div class="row">
                    <div class="col">
                        <div class="page-header-left">
                            <ol class="breadcrumb">
                                <li class="breadcrumb-item"><a href="{{route('admin.dashboard')}}"><i
                                                data-feather="home"> </i> {{ trans('admin.dashboard') }} </a></li>
                                <li class="breadcrumb-item active">{{ $pageTitle }} ({{ $messages->total() }})</li>
                            </ol>
                        </div>
                    </div>

                </div>
            </div>
        </div>

        <div class="container-fluid">
            <div class="row">

                <div class="col-sm-12">
                    <div class="card">
                        @if( count($messages) > 0)
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="display dataTable messages-table" id="basic-1">
                                        <thead>
                                        <tr>
                                            <th style="display: none">#</th>
                                            <th>{{ trans('admin.name') }}</th>
                                            <th>{{ trans('admin.accounts.phone') }}</th>
                                            <th>{{ trans('admin.accounts.email') }}</th>
                                            <th>{{ $messageLabel }}</th>
                                            <th> {{ trans('admin.created_at') }}</th>
                                            <th> {{ trans('admin.reply') }}</th>
                                            <th> {{ trans('admin.action') }}</th>
                                        </tr>
                                        </thead>
                                        <tbody>
                                        @foreach($messages as $index=>$message)
                                            @php
                                                $complaintImages = [];
                                                $replyImages = [];

                                                $rawComplaintImage = $message->getRawOriginal('image') ?? null;
                                                if (!empty($rawComplaintImage)) {
                                                    $complaintImages[] = asset('media/clinics/complain/' . $rawComplaintImage);
                                                }

                                                foreach (['complaint_image', 'complain_image'] as $imageField) {
                                                    if (!empty($message->{$imageField})) {
                                                        $complaintImages[] = $message->{$imageField};
                                                    }
                                                }

                                                foreach (['reply_image', 'response_image'] as $imageField) {
                                                    if (!empty($message->{$imageField})) {
                                                        $replyImages[] = $message->{$imageField};
                                                    }
                                                }

                                                $complaintImages = array_values(array_unique($complaintImages));
                                                $replyImages = array_values(array_unique($replyImages));
                                                $complainText = trim((string) $message->complain);
                                                $replyText = trim((string) $message->reply);
                                                $isLongComplain = mb_strlen($complainText) > 140;
                                                $isLongReply = mb_strlen($replyText) > 140;
                                            @endphp
                                            <tr>
                                                <td style="display: none">{{$index + 1}}</td>
                                                <td>{{ optional($message->users)->name }}</td>
                                                <td>{{ optional($message->users)->phone }}</td>
                                                <td>{{ optional($message->users)->email }}</td>
                                                <td class="message-text">
                                                    <div class="message-preview {{ $isLongComplain ? 'long-text' : '' }}">{{ $complainText ?: '-' }}</div>
                                                    @if(count($complaintImages))
                                                        <div class="message-media-list">
                                                            @foreach($complaintImages as $image)
                                                                <a class="message-thumb" href="{{ $image }}" target="_blank" rel="noopener">
                                                                    <img src="{{ $image }}" alt="{{ $messageLabel }}">
                                                                </a>
                                                            @endforeach
                                                        </div>
                                                    @endif
                                                    @if($isLongComplain || count($complaintImages))
                                                        <button class="btn btn-link details-link" type="button" data-toggle="modal"
                                                                data-target="#message-details-{{ $message->id }}">
                                                            {{ trans('admin.show') }}
                                                        </button>
                                                    @endif
                                                </td>
                                                <td>{{ $message->created_at }}</td>
                                                @if($replyText !== '' || count($replyImages))
                                                    <td class="reply-text">
                                                        <div class="message-preview {{ $isLongReply ? 'long-text' : '' }}">{{ $replyText ?: '-' }}</div>
                                                        @if(count($replyImages))
                                                            <div class="message-media-list">
                                                                @foreach($replyImages as $image)
                                                                    <a class="message-thumb" href="{{ $image }}" target="_blank" rel="noopener">
                                                                        <img src="{{ $image }}" alt="{{ trans('admin.reply') }}">
                                                                    </a>
                                                                @endforeach
                                                            </div>
                                                        @endif
                                                        @if($isLongReply || count($replyImages))
                                                            <button class="btn btn-link details-link" type="button" data-toggle="modal"
                                                                    data-target="#message-details-{{ $message->id }}">
                                                                {{ trans('admin.show') }}
                                                            </button>
                                                        @endif
                                                    </td>
                                                @else
                                                    <td class="reply-text">
                                                        <div class="message-preview is-empty">{{ trans('admin.no_response') }}</div>
                                                    </td>
                                                @endif
                                                <td class="actions-cell">
                                                    @if($canReply)
                                                        <button class="btn btn-primary reply-action-btn" type="button" data-toggle="modal"
                                                                data-target="#{{ $message->id }}"
                                                                data-whatever="@socialMedia"><i class="fa fa-edit"></i>
                                                            {{ trans('admin.reply') }}
                                                        </button>
                                                    @endif
                                                    @if($canDelete)
                                                        <form action="{{ route('delete-message', $message->id) }}"
                                                              method="post" style="display: inline-block">
                                                            {{ csrf_field() }}
                                                            {{ method_field('delete') }}
                                                            <button type="submit"
                                                                    class="btn btn-danger delete delete-action-btn"
                                                                    title="{{ trans('admin.delete') }}"><i
                                                                        class="fa fa-trash"></i>
                                                            </button>
                                                        </form>
                                                    @endif

                                                    @if($canReply)
                                                    <div class="modal fade" id="{{ $message->id }}" tabindex="-1"
                                                             role="dialog"
                                                             aria-labelledby="exampleModalLabel" aria-hidden="true">
                                                        <div class="modal-dialog" role="document">
                                                            <div class="modal-content">
                                                                <div class="modal-header">
                                                                    <h5 class="modal-title"> @lang('admin.reply_message')
                                                                        ( {{ optional($message->users)->name }} )</h5>
                                                                    <button class="close" type="button"
                                                                            data-dismiss="modal"
                                                                            aria-label="Close">
                                                                        <span aria-hidden="true">&times;</span></button>
                                                                </div>
                                                                <div class="modal-body">
                                                                    <form class="needs-validation" novalidate=""
                                                                          action="{{route('add-reply',$message->id)}}"
                                                                          method="POST" enctype="multipart/form-data">
                                                                        {{ method_field('POST') }}
                                                                        {{ csrf_field() }}

                                                                        <div class="form-group">
                                                                            <label for="validationCustom05"
                                                                                   class="col-form-label page-header-left">{{ trans('admin.reply') }}  </label>
                                                                            <textarea class="form-control"
                                                                                      name="message"
                                                                                      placeholder="{{ trans('admin.enter') }} {{ trans('admin.reply') }}"
                                                                                      required>{{ $message->reply }}</textarea>
                                                                            <div
                                                                                    class=" invalid-feedback">{{ $errors->first('value') }}</div>
                                                                        </div>

                                                                        <div class="modal-footer">
                                                                            <button class="btn btn-primary"
                                                                                    type="submit">
                                                                                @lang('admin.send')
                                                                            </button>
                                                                            <button class="btn btn-secondary"
                                                                                    type="button"
                                                                                    data-dismiss="modal"> {{ trans('admin.close') }}
                                                                            </button>
                                                                        </div>
                                                                    </form>
                                                                </div>

                                                            </div>
                                                        </div>
                                                    </div>
                                                    @endif


                                                    <div class="modal fade" id="message-details-{{ $message->id }}" tabindex="-1"
                                                         role="dialog" aria-hidden="true">
                                                        <div class="modal-dialog modal-lg" role="document">
                                                            <div class="modal-content">
                                                                <div class="modal-header">
                                                                    <h5 class="modal-title">{{ $pageTitle }} - {{ optional($message->users)->name }}</h5>
                                                                    <button class="close" type="button"
                                                                            data-dismiss="modal"
                                                                            aria-label="Close">
                                                                        <span aria-hidden="true">&times;</span></button>
                                                                </div>
                                                                <div class="modal-body">
                                                                    <div class="message-details-block">
                                                                        <h6>{{ $messageLabel }}</h6>
                                                                        <div class="message-details-content">{{ $complainText ?: '-' }}</div>
                                                                        @foreach($complaintImages as $image)
                                                                            <a href="{{ $image }}" target="_blank" rel="noopener">
                                                                                <img class="message-full-image" src="{{ $image }}" alt="{{ $messageLabel }}">
                                                                            </a>
                                                                        @endforeach
                                                                    </div>

                                                                    <div class="message-details-block">
                                                                        <h6>{{ trans('admin.reply') }}</h6>
                                                                        @if($replyText !== '' || count($replyImages))
                                                                            @if($replyText !== '')
                                                                                <div class="message-details-content">{{ $replyText }}</div>
                                                                            @endif
                                                                            @foreach($replyImages as $image)
                                                                                <a href="{{ $image }}" target="_blank" rel="noopener">
                                                                                    <img class="message-full-image" src="{{ $image }}" alt="{{ trans('admin.reply') }}">
                                                                                </a>
                                                                            @endforeach
                                                                        @else
                                                                            <div class="message-preview is-empty">{{ trans('admin.no_response') }}</div>
                                                                        @endif
                                                                    </div>
                                                                </div>
                                                                <div class="modal-footer">
                                                                    <button class="btn btn-secondary" type="button"
                                                                            data-dismiss="modal">{{ trans('admin.close') }}</button>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>


                                                </td>


                                            </tr>
                                        @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            {{ $messages->links() }}
                        @else
                            <div class="card-body">
                                <div class="messages-empty" role="status" aria-live="polite">
                                    <div class="messages-empty-visual">
                                        <div class="messages-empty-icon">
                                            <i class="fa-regular {{ $isPatientMessages ? 'fa-comments' : 'fa-inbox' }}"></i>
                                        </div>
                                        <span class="messages-empty-dot" aria-hidden="true"></span>
                                    </div>
                                    <h4>{{ $isPatientMessages ? trans('admin.no_messages_yet') : trans('admin.no_data') }}</h4>
                                    <p>
                                        {{ $isPatientMessages
                                            ? trans('admin.patient_messages_empty')
                                            : trans('admin.complaints_box_empty') }}
                                    </p>
                                    <div class="messages-empty-meta">{{ $pageTitle }} · 0</div>
                                </div>
                            </div>
                        @endif

                    </div>
                </div>
            </div>


        </div>
    </div>


@endsection
