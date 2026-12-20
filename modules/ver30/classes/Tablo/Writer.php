<?php defined('SYSPATH') OR die('No direct script access.');

/**
 * Единая точка сериализации команд вывода на табло.
 *
 * CVS, диспетчер AdTablo и ручной вывод работают в разных PHP-процессах,
 * поэтому перед серией команд одного источника табло блокируется файловой
 * блокировкой. Это не даёт рекламе вклиниться между командами CVS
 * clearTablo -> text -> scrolText.
 *
 * Блокировка не заменяет мьютекс AdTablo: мьютекс остаётся признаком того,
 * что табло занято сообщением CVS. Writer только сериализует фактическую
 * отправку.
 *
 * @package    ver30
 * @category   Tablo
 */
class Tablo_Writer
{
	const LOCK_PREFIX = 'tablo_writer_';
	const WAIT_CVS    = 5.0;
	const WAIT_MANUAL = 2.0;

	/**
	 * Захватить блокировку табло.
	 *
	 * Для CVS допустимо подождать: сообщение проезда не должно теряться из-за
	 * короткой рекламной отправки. Для рекламы и ручного вывода ожидание не
	 * делается: лучше пропустить попытку и повторить на следующем тике.
	 *
	 * @param  integer     $id_tablo
	 * @param  string      $source    adtablo | cvs | manual
	 * @param  float|NULL  $wait      секунды ожидания блокировки
	 * @return array|FALSE токен для release()
	 */
	public static function acquire($id_tablo, $source, $wait = NULL)
	{
		$id_tablo = (int) $id_tablo;

		if ($id_tablo < 1)
			return FALSE;

		$source = (string) $source;

		if ($wait === NULL)
		{
			if ($source === 'cvs')
			{
				$wait = self::WAIT_CVS;
			}
			elseif ($source === 'manual')
			{
				$wait = self::WAIT_MANUAL;
			}
			else
			{
				$wait = 0.0;
			}
		}

		$wait = max(0.0, (float) $wait);
		$path = self::lock_path($id_tablo);
		$handle = @fopen($path, 'c+');

		if ( ! $handle)
		{
			self::log_error('не удалось открыть файл блокировки '.$path);
			return self::degraded_token($id_tablo, $source);
		}

		$locked   = FALSE;
		$deadline = microtime(TRUE) + $wait;

		while (TRUE)
		{
			if (@flock($handle, LOCK_EX | LOCK_NB))
			{
				$locked = TRUE;
				break;
			}

			if (microtime(TRUE) >= $deadline)
				break;

			usleep(50000);
		}

		if ( ! $locked)
		{
			@fclose($handle);

			// Для рекламы и ручного вывода блокировка означает "занято":
			// caller не отправляет команду и повторит попытку позже.
			if (in_array($source, array('adtablo', 'manual'), TRUE))
			{
				return array(
					'id_tablo' => $id_tablo,
					'source'   => $source,
					'lock'     => NULL,
					'locked'   => FALSE,
					'degraded' => FALSE,
					'deferred' => TRUE,
				);
			}

			// CVS не должен останавливать проезд из-за занятого writer'а:
			// после таймаута отправляем в текущем режиме, но пишем в лог.
			self::log_error(
				'не удалось получить блокировку табло #'.$id_tablo
				.' за '.$wait.' с; команда CVS отправлена без сериализации'
			);

			return self::degraded_token($id_tablo, $source);
		}

		return array(
			'id_tablo' => $id_tablo,
			'source'   => $source,
			'lock'     => $handle,
			'locked'   => TRUE,
			'degraded' => FALSE,
			'deferred' => FALSE,
		);
	}

	/**
	 * Освободить блокировку.
	 *
	 * @param  array|NULL $token
	 * @return void
	 */
	public static function release($token)
	{
		if ( ! is_array($token))
			return;

		if (empty($token['locked']) OR empty($token['lock']))
			return;

		if (is_resource($token['lock']))
		{
			@flock($token['lock'], LOCK_UN);
			@fclose($token['lock']);
		}
	}

	/**
	 * @param  integer $id_tablo
	 * @param  string  $source
	 * @return array
	 */
	protected static function degraded_token($id_tablo, $source)
	{
		return array(
			'id_tablo' => (int) $id_tablo,
			'source'   => (string) $source,
			'lock'     => NULL,
			'locked'   => FALSE,
			'degraded' => TRUE,
			'deferred' => FALSE,
		);
	}

	/**
	 * @param  integer $id_tablo
	 * @return string
	 */
	protected static function lock_path($id_tablo)
	{
		$directory = defined('APPPATH')
			? APPPATH.'cache'
			: sys_get_temp_dir();

		return rtrim($directory, '/\\').DIRECTORY_SEPARATOR
			.self::LOCK_PREFIX.(int) $id_tablo.'.lock';
	}

	/**
	 * @param  string $message
	 * @return void
	 */
	protected static function log_error($message)
	{
		try
		{
			if (class_exists('Kohana', FALSE) AND class_exists('Log') AND Kohana::$log)
			{
				Kohana::$log->add(Log::ERROR, 'Tablo_Writer: '.$message);
			}
		}
		catch (Exception $e)
		{
			// Ошибка логирования не должна влиять на вывод на табло.
		}
	}
}
