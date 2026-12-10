<?php
use PHPUnit\Framework\TestCase;
final class AuditorTest extends TestCase {
 public function testCeldaSinAfirmacionesQuedaSinEvidencia():void{$this->assertSame('sin_evidencia',AuditorService::state(true,[]));}
 public function testCeldaSoloConSugerenciasNoQuedaCubierta():void{$this->assertSame('solo_sugerida',AuditorService::state(true,[['estado'=>'sugerido_preverix'],['estado'=>'pendiente_conflicto']]));}
 public function testCeldaConClienteAdmisibleTieneEvidencia():void{$this->assertSame('con_evidencia_cliente',AuditorService::state(true,[['estado'=>'confirmado_cliente']]));}
 public function testNueveCeldasCubiertasConservanFraseLiteralSinExhaustividad():void{$cells=[];for($i=1;$i<=9;$i++)$cells[]=['id_celda'=>$i,'estado'=>'con_evidencia_cliente'];$a=AuditorService::summarize($cells);$this->assertSame('Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos',$a['limite_declarado']['nota']);$this->assertSame(0,$a['resumen']['total_vacios']);$this->assertFalse($a['resumen']['cobertura_total']);}
 public function testTerceroEsEvidenciaParcial():void{$this->assertSame('evidencia_parcial',AuditorService::state(true,[['estado'=>'reportado_tercero']]));}
 public function testCeldaNoAplicableNoExigeEvidencia():void{$this->assertSame('no_aplica',AuditorService::state(false,[]));}
}
