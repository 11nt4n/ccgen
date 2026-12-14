<?php
return [
 // Enable only on an isolated worker whose Docker engine data is verified on D.
 'enabled'=>(bool)env('SOURCE_SANDBOX_ENABLED',false),
 'docker'=>env('SOURCE_SANDBOX_DOCKER',''),
 'engine_data'=>env('SOURCE_SANDBOX_DATA_ROOT',''),
 'images'=>[
  'python'=>env('SOURCE_SANDBOX_PYTHON_IMAGE',''),
  'node'=>env('SOURCE_SANDBOX_NODE_IMAGE',''),
  'php'=>env('SOURCE_SANDBOX_PHP_IMAGE',''),
 ],
 'timeout'=>120,
];