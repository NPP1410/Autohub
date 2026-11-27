@extends('back-end.pages.frontend-members.shell')
@section('member-content')
<div class="card"><div class="card-body"><div class="d-flex justify-content-between gap-3 mb-3"><h4>สมาชิก B2C / B2B</h4><a class="btn btn-primary" href="{{ route('webpanel.frontend-members.add') }}">สร้างบัญชี B2B</a></div>
<form method="get" class="d-flex gap-2 mb-3"><input class="form-control" name="q" value="{{ request('q') }}" maxlength="150" placeholder="ชื่อ อีเมล หรือ Username"><button class="btn btn-outline-primary">ค้นหา</button></form>
<div class="table-responsive"><table class="table"><thead><tr><th>ประเภท</th><th>ชื่อ / บริษัท</th><th>Username</th><th>Email</th><th>สถานะ</th><th></th></tr></thead><tbody>
@forelse($members as $item)<tr><td>{{ strtoupper($item->account_type) }}</td><td>{{ $item->name }}</td><td>{{ $item->username ?? '—' }}</td><td>{{ $item->email }}</td><td>{{ $item->is_active ? 'ใช้งาน' : 'ปิดใช้งาน' }}</td><td><a href="{{ route('webpanel.frontend-members.edit',['id'=>$item->id]) }}">{{ $item->isBusiness() ? 'จัดการบัญชี' : 'กำหนดเป็น B2B' }}</a></td></tr>@empty<tr><td colspan="6">ไม่พบสมาชิก</td></tr>@endforelse
</tbody></table></div>{{ $members->links() }}</div></div>
@endsection