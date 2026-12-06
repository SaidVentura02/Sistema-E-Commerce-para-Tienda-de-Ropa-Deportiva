import * as THREE from 'three';
import { OrbitControls } from 'three/addons/controls/OrbitControls.js';
import { GLTFLoader } from 'three/addons/loaders/GLTFLoader.js';

const root = document.getElementById('three-canvas');
const status = document.getElementById('status');
const empty = document.getElementById('empty');
const controlsPanel = document.getElementById('partlist');
const explode = document.getElementById('explode');
const percent = document.getElementById('percent');
const autoBtn = document.getElementById('auto');
const resetBtn = document.getElementById('reset');
const input = document.getElementById('pick-file');
const radialBtn = document.getElementById('mode-radial');
const verticalBtn = document.getElementById('mode-vertical');
const scene = new THREE.Scene();
const camera = new THREE.PerspectiveCamera(38,1,.01,1000);
camera.position.set(3,2,5);
const renderer = new THREE.WebGLRenderer({antialias:true,alpha:true});
renderer.setPixelRatio(Math.min(window.devicePixelRatio,2));
renderer.outputColorSpace=THREE.SRGBColorSpace;
renderer.toneMapping=THREE.ACESFilmicToneMapping;
renderer.toneMappingExposure=1.3;
root.appendChild(renderer.domElement);
scene.add(new THREE.HemisphereLight(0xe5f3ff,0x41546c,2.7));
const key = new THREE.DirectionalLight(0xffffff,4);key.position.set(4,7,5);scene.add(key);
const rim = new THREE.DirectionalLight(0xc7f96b,3);rim.position.set(-5,2,-4);scene.add(rim);
const orbit=new OrbitControls(camera,renderer.domElement);
orbit.enableDamping=true;orbit.dampingFactor=.065;orbit.minDistance=1;orbit.maxDistance=18;
let model=null, parts=[], auto=false, localUrl=null;
function say(msg){status.textContent=msg;}
function resize(){const width=root.clientWidth;const height=root.clientHeight;renderer.setSize(width,height,false);camera.aspect=width/height;camera.updateProjectionMatrix();}
new ResizeObserver(resize).observe(root);
function classify(mesh){const s=mesh.name.toLowerCase();if(/lace|cordon|shoelace|eyelet/.test(s))return 'Cordones';if(/outsole|sole_bottom|rubber|suela/.test(s))return 'Suela';if(/midsole|foam|boost|entresuela/.test(s))return 'Entresuela';if(/upper|body|leather|mesh|corte/.test(s))return 'Corte superior';return 'Sin clasificar';}
function load(url){say('Cargando archivo 3D...');const loader=new GLTFLoader();loader.load(url,gltf=>{
  if(model)scene.remove(model);model=gltf.scene;model.updateMatrixWorld(true);
  const bbox=new THREE.Box3().setFromObject(model);const size=bbox.getSize(new THREE.Vector3());const center=bbox.getCenter(new THREE.Vector3());
  const scale=2.5/Math.max(size.x,size.y,size.z,0.001);model.scale.setScalar(scale);model.position.copy(center).multiplyScalar(-scale);model.updateMatrixWorld(true);
  scene.add(model);camera.position.set(3.3,2,4.4);orbit.target.set(0,0,0);orbit.update();
  parts=[];model.traverse(obj=>{if(!obj.isMesh)return;parts.push({obj,name:obj.name||`Malla ${parts.length+1}`,category:classify(obj),original:obj.position.clone(),offset:new THREE.Vector3()});});
  // Las categorías se asignan manualmente según la geometría del GLB.
  empty.classList.add('hidden');explode.value=0;percent.textContent='0%';buildParts();applyExplode();
  say(`Modelo cargado: ${parts.length} mallas. Revisa la clasificación de piezas antes de presentar el despiece.`);
},progress=>{if(progress.total)say(`Cargando: ${Math.round(progress.loaded/progress.total*100)}%`);},err=>{say('No se pudo cargar el GLB. Verifica public/models/adidas-superstar/adidas-superstar.glb o selecciona un archivo local.');console.error(err);});}
function buildParts(){controlsPanel.innerHTML='';const labels=['Sin clasificar','Suela','Entresuela','Corte superior','Cordones'];parts.forEach((part,i)=>{const row=document.createElement('div');row.className='part';const label=document.createElement('span');label.textContent=part.name;const sel=document.createElement('select');sel.setAttribute('aria-label',`Clasificación de ${part.name}`);labels.forEach(value=>{const o=document.createElement('option');o.value=value;o.textContent=value;if(value===part.category)o.selected=true;sel.appendChild(o);});sel.addEventListener('change',()=>{part.category=sel.value;applyExplode();});row.append(label,sel);controlsPanel.appendChild(row);});}
// Dos modos de despiece:
// VERTICAL: suela hacia abajo y corte superior hacia arriba.
// RADIAL 360: cada grupo sale del centro hacia una dirección diferente.
// Los desplazamientos se expresan en el espacio del modelo y se convierten
// a coordenadas del padre, porque los GLB pueden contener mallas rotadas.
const verticalDistances = {
  'Suela': -1.55,
  'Entresuela': -0.78,
  'Corte superior': 0.92,
  'Cordones': 1.65,
  'Sin clasificar': 0
};
// Vectores distintos: amplitudes grandes para que las piezas se aprecien.
// X e Z separan hacia los lados y profundidad; Y añade altura.
const radialDirections = {
  'Suela': new THREE.Vector3(-0.60, -0.85,  0.70).normalize(),
  'Entresuela': new THREE.Vector3(0.95, -0.30, -0.65).normalize(),
  'Corte superior': new THREE.Vector3(0.72, 0.88, 0.55).normalize(),
  'Cordones': new THREE.Vector3(-0.75, 1.08, -0.75).normalize(),
  'Sin clasificar': new THREE.Vector3(0, 0, 0)
};
const radialDistances = { 'Suela': 1.95, 'Entresuela': 1.55, 'Corte superior': 1.75, 'Cordones': 2.15, 'Sin clasificar': 0 };
let mode = 'radial';
let currentExplode = 0;
let desiredExplode = 0;
const invParent = new THREE.Matrix4();
const pointA = new THREE.Vector3();
const pointB = new THREE.Vector3();
const localDelta = new THREE.Vector3();
const worldDelta = new THREE.Vector3();
const modelRotation = new THREE.Quaternion();
function setMode(next){
  mode = next;
  radialBtn.classList.toggle('active', next==='radial');
  verticalBtn.classList.toggle('active', next==='vertical');
  radialBtn.setAttribute('aria-pressed', String(next==='radial'));
  verticalBtn.setAttribute('aria-pressed', String(next==='vertical'));
}
radialBtn.addEventListener('click',()=>setMode('radial'));
verticalBtn.addEventListener('click',()=>setMode('vertical'));
function applyExplode(){
  desiredExplode = Number(explode.value)/100;
  percent.textContent = `${Math.round(desiredExplode*100)}%`;
}
function moveParts(){
  currentExplode += (desiredExplode-currentExplode)*0.12;
  if(Math.abs(desiredExplode-currentExplode)<0.0001) currentExplode=desiredExplode;
  // Convertimos cada dirección desde los ejes del tenis hacia la escena.
  // Así los componentes continúan separados incluso al rotar el modelo.
  model.updateMatrixWorld(true);
  model.getWorldQuaternion(modelRotation);
  for(const p of parts){
    if(mode === 'radial'){
      worldDelta.copy(radialDirections[p.category]).multiplyScalar(radialDistances[p.category]*currentExplode);
      worldDelta.applyQuaternion(modelRotation);
    } else {
      worldDelta.set(0, verticalDistances[p.category]*currentExplode, 0);
    }
    invParent.copy(p.obj.parent.matrixWorld).invert();
    pointA.set(0,0,0).applyMatrix4(invParent);
    pointB.copy(worldDelta).applyMatrix4(invParent);
    localDelta.subVectors(pointB,pointA);
    p.obj.position.copy(p.original).add(localDelta);
  }
}

explode.addEventListener('input',applyExplode);
autoBtn.addEventListener('click',()=>{auto=!auto;autoBtn.textContent=auto?'Pausar rotación':'Rotación automática';});
resetBtn.addEventListener('click',()=>{explode.value=0;applyExplode();camera.position.set(3.3,2,4.4);orbit.target.set(0,0,0);orbit.update();});
input.addEventListener('change',()=>{const file=input.files?.[0];if(!file)return;if(localUrl)URL.revokeObjectURL(localUrl);localUrl=URL.createObjectURL(file);load(localUrl);});
function tick(){orbit.update();if(auto&&model)model.rotation.y+=.0035;if(model)moveParts();renderer.render(scene,camera);}
renderer.setAnimationLoop(tick);resize();
load('/models/adidas-superstar/adidas-superstar.glb');
