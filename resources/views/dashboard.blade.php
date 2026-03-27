<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Laravel API Dashboard PRO++</title>

<style>

body{
margin:0;
font-family:Arial;
background:#0f172a;
color:#e2e8f0;
display:flex;
height:100vh;
}

.sidebar{
width:250px;
background:#020617;
padding:20px;
border-right:1px solid #1e293b;
}

.sidebar h2{
margin-bottom:20px;
}

.sidebar a{
display:block;
padding:8px;
margin-bottom:6px;
color:#94a3b8;
text-decoration:none;
border-radius:6px;
}

.sidebar a:hover{
background:#1e293b;
color:white;
}

.main{
flex:1;
padding:25px;
overflow:auto;
}

.search{
padding:10px;
width:320px;
border-radius:6px;
border:none;
margin-bottom:20px;
}

table{
width:100%;
border-collapse:collapse;
}

th,td{
padding:12px;
text-align:left;
}

th{
background:#1e293b;
}

tr:nth-child(even){
background:#1e293b;
}

.method{
padding:4px 10px;
border-radius:6px;
font-size:12px;
font-weight:bold;
}

.GET{background:#22c55e;}
.POST{background:#3b82f6;}
.PUT{background:#f59e0b;}
.DELETE{background:#ef4444;}

button{
border:none;
padding:6px 10px;
border-radius:6px;
margin-right:4px;
cursor:pointer;
}

.test{background:#2563eb;color:white;}
.copy{background:#16a34a;color:white;}

textarea{
width:100%;
height:120px;
margin-top:10px;
background:#020617;
color:white;
border:1px solid #1e293b;
border-radius:6px;
padding:10px;
}

pre{
background:#020617;
padding:20px;
margin-top:20px;
border-radius:8px;
max-height:400px;
overflow:auto;
}

.panel{
margin-top:20px;
}

</style>

<script>

function searchApi(){

let input=document.getElementById("search").value.toLowerCase();
let rows=document.querySelectorAll("tbody tr");

rows.forEach(row=>{
let text=row.innerText.toLowerCase();
row.style.display=text.includes(input)?"":"none";
});

}

function copyUrl(url){

navigator.clipboard.writeText(window.location.origin+'/'+url);
alert("Copied");

}

function loadApi(url,method){

document.getElementById("api_url").value=url;
document.getElementById("api_method").value=method;

}

async function sendApi(){

let url=document.getElementById("api_url").value;
let method=document.getElementById("api_method").value;

let body=document.getElementById("api_body").value;

let result=document.getElementById("result");

result.innerText="Loading...";

let options={method:method};

if(method!="GET" && body){

options.headers={
"Content-Type":"application/json"
};

options.body=body;

}

try{

let res=await fetch(window.location.origin+"/"+url,options);

let text=await res.text();

try{

result.innerText=JSON.stringify(JSON.parse(text),null,2);

}catch{

result.innerText=text;

}

}catch(e){

result.innerText="Error: "+e;

}

}

</script>

</head>

<body>

<div class="sidebar">

<h2>API Admin</h2>

<a href="#">Dashboard</a>
<a href="#">Users</a>
<a href="#">Novels</a>
<a href="#">Comments</a>
<a href="#">Notifications</a>

</div>

<div class="main">

<h1>Laravel API Dashboard PRO++</h1>

<input id="search" class="search" onkeyup="searchApi()" placeholder="Search API...">

<table>

<thead>
<tr>
<th>Method</th>
<th>Endpoint</th>
<th>Controller</th>
<th>Tools</th>
</tr>
</thead>

<tbody>

@foreach($routes as $r)

<tr>

<td>
<span class="method {{ $r['method'] }}">
{{ $r['method'] }}
</span>
</td>

<td>/{{ $r['uri'] }}</td>

<td>{{ $r['action'] }}</td>

<td>

<button class="test" onclick="loadApi('{{ $r['uri'] }}','{{ $r['method'] }}')">Use</button>

<button class="copy" onclick="copyUrl('{{ $r['uri'] }}')">Copy</button>

</td>

</tr>

@endforeach

</tbody>

</table>

<div class="panel">

<h2>API Tester</h2>

<input id="api_url" placeholder="endpoint" style="width:300px;padding:8px;border-radius:6px;border:none">

<select id="api_method" style="padding:8px;border-radius:6px">
<option>GET</option>
<option>POST</option>
<option>PUT</option>
<option>DELETE</option>
</select>

<button class="test" onclick="sendApi()">Send</button>

<textarea id="api_body" placeholder='{"user_id":1}'></textarea>

</div>

<pre id="result">API response will appear here...</pre>

</div>

</body>
</html>