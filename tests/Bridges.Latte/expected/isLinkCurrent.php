%A%
		echo '<a href="';
		echo %a%$this->global->uiControl->link('default')%a% /* pos 1:4 */;
		echo '"';
		echo %a%$presenter->isLinkCurrent() ? 'current'%a% /* pos 1:21 */;
		echo '>n:href before n:class</a>

<a href="';
		echo %a%$this->global->uiControl->link('default')%a% /* pos 3:52 */;
		echo '"';
		echo %a%$presenter->isLinkCurrent() ? 'current'%a% /* pos 3:4 */;
		echo '>n:href after n:class</a>

<a href="';
		echo %a%$this->global->uiControl->link('default')%a% /* pos 5:10 */;
		echo '"';
		echo %a%$presenter->isLinkCurrent() ? 'current'%a% /* pos 5:26 */;
		echo '>href before n:class</a>

<a';
		echo %a%$presenter->isLinkCurrent() ? 'current'%a% /* pos 7:4 */;
		echo ' href="';
		echo %a%$this->global->uiControl->link('default')%a% /* pos 7:58 */;
		echo '">href after n:class</a>

<a href="';
		echo %a%$this->global->uiControl->link('default')%a% /* pos 9:49 */;
		echo '"';
		echo %a%($this->global->fn->isLinkCurrent)($this, 'default') ? 'current'%a% /* pos 9:4 */;
		echo '>custom function</a>
';
%A%
