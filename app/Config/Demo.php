<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * 닫힌 테스트 사이트를 컨테이너로 잠깐 여는 데모 모드. env `demo.enabled` 로만 켠다.
 */
class Demo extends BaseConfig
{
    public bool $enabled = false;
}
