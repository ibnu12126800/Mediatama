"""Run against a local Mediatama instance with a short WebM file."""

import getpass
import re
import secrets
import sys
import time
from pathlib import Path

import requests

URL = 'http://localhost:8081/Mediatama/'
admin = requests.Session()
customer = requests.Session()
sample = Path(sys.argv[1]).read_bytes()


def page(session):
    response = session.get(URL, timeout=10)
    response.raise_for_status()
    return response.text


def post(session, path, files=None, **data):
    token = re.search(r'name="csrf_test_name" value="([^"]+)', page(session))[1]
    data['csrf_test_name'] = token
    response = session.post(URL + path, data=data, files=files, timeout=20)
    response.raise_for_status()
    return response.text


def record_id(html, marker, action, tag):
    for row in html.split(tag):
        if marker in row:
            return re.search(action + r'/(\d+)', row)[1]
    raise AssertionError(marker)


password = secrets.token_hex(8)
email = password + '@example.test'
login = post(admin, 'login', email='admin@mediatama.test', password=getpass.getpass())
assert 'PANEL ADMIN' in login
cid = vid = None
try:
    created = post(admin, 'customer', name=password, email=email, password=password)
    cid = record_id(created, email, 'hapus/customer', '<article>')
    edited = post(admin, 'customer', id=cid, name='Edited'+password, email=email, password='')
    assert 'Edited'+password in edited
    uploaded = post(admin, 'video', files={'video': ('sample.webm', sample, 'video/webm')}, title=password)
    vid = record_id(uploaded, '<h3>'+password+'</h3>', 'hapus/video', '<div class="card">')
    edited = post(admin, 'video', id=vid, title='Title'+password)
    assert 'Title'+password in edited
    login = post(customer, 'login', email=email, password=password)
    assert 'RUANG CUSTOMER' in login
    stream = URL+'tonton/'+vid
    assert customer.get(stream, timeout=10).status_code == 403
    pending = post(customer, 'minta/'+vid)
    assert 'Menunggu' in pending
    rid = record_id(page(admin), '<b>Title'+password+'</b>', 'setujui', '<article>')
    try:
        post(customer, 'setujui/'+rid, minutes=1)
        raise AssertionError('Customer can approve requests')
    except requests.HTTPError as error:
        assert error.response.status_code == 404
    post(admin, 'setujui/'+rid, minutes=1)
    assert 'Aktif sampai' in page(customer)
    chunk = customer.get(stream, headers={'Range': 'bytes=0-15'}, timeout=10)
    assert chunk.status_code == 206 and chunk.content == sample[:16]
    assert customer.get(stream, timeout=10).content == sample
    time.sleep(61)
    assert customer.get(stream, timeout=10).status_code == 403
    assert 'Minta akses ulang' in page(customer)
    pending = post(customer, 'minta/'+vid)
    assert 'Menunggu' in pending
finally:
    if vid:
        deleted = post(admin, 'hapus/video/'+vid)
        assert 'Title'+password not in deleted
    if cid:
        deleted = post(admin, 'hapus/customer/'+cid)
        assert email not in deleted
print('OK')
